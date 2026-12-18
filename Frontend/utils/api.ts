export function getCurrentHostname(): string {
  try {
    const previewHost = useState<string | null>('previewCompanyHost', () => null);
    if (previewHost.value) {
      return previewHost.value;
    }
  } catch {
    // Ignore outside Nuxt context
  }

  if (import.meta.client) {
    try {
      const params = new URLSearchParams(window.location.search);
      const token = params.get('preview_token')?.trim();
      const q = params.get('preview_host')?.trim();
      if (token && q) {
        return q.split(':')[0];
      }
    } catch {
      // ignore URL error
    }
  }

  try {
    const event = useRequestEvent();
    const rawHost =
      event?.node?.req?.headers?.['x-forwarded-host'] ||
      event?.node?.req?.headers?.host ||
      (event?.node?.req?.headers?.[':authority'] as string | undefined);

    const host = Array.isArray(rawHost) ? rawHost[0] : rawHost;
    if (host) {
      return String(host).split(',')[0].trim().split(':')[0];
    }
  } catch {
    // Fallback to client window lookup
  }

  if (import.meta.client) {
    return window.location.hostname || 'localhost';
  }

  return 'localhost';
}

function getForwardedProto(): string {
  if (import.meta.client) {
    return window.location.protocol === 'https:' ? 'https' : 'http';
  }
  try {
    const event = useRequestEvent();
    const rawProto = event?.node?.req?.headers?.['x-forwarded-proto'];
    const proto = Array.isArray(rawProto) ? rawProto[0] : rawProto;
    if (proto) {
      return String(proto).split(',')[0].trim().toLowerCase() === 'https' ? 'https' : 'http';
    }
  } catch {
    // ignore outside request event
  }
  return 'http';
}

/**
 * Returns internal Docker API URL during SSR, and empty string (same-origin relative `/api/...`)
 * in the browser so every tenant portal queries its own domain cleanly.
 */
export function getApiBaseUrl(): string {
  const config = useRuntimeConfig();
  if (import.meta.server) {
    return String(config.apiUrl || 'http://nginx').replace(/\/+$/, '');
  }
  return String(config.public.apiUrl || '').replace(/\/+$/, '');
}

function buildRequestHeaders(
  token?: string | null,
  extraHeaders?: Record<string, string>,
): Record<string, string> {
  const hostname = getCurrentHostname();
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Portal-Hostname': hostname,
    ...(extraHeaders || {}),
  };

  if (import.meta.server) {
    headers['X-Forwarded-Host'] = hostname;
    headers['X-Forwarded-Proto'] = getForwardedProto();
    const config = useRuntimeConfig();
    if (config.internalProxySecret) {
      headers['X-Internal-Proxy-Secret'] = String(config.internalProxySecret);
    }
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  return headers;
}

export async function portalFetch<T = any>(
  path: string,
  options: {
    method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
    body?: any;
    query?: Record<string, any>;
    token?: string | null;
    headers?: Record<string, string>;
  } = {},
): Promise<T> {
  const baseUrl = getApiBaseUrl();
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const headers = buildRequestHeaders(options.token, options.headers);

  return await $fetch<T>(`${baseUrl}${cleanPath}`, {
    method: options.method || 'GET',
    query: options.query,
    body: options.body,
    headers,
    credentials: import.meta.client ? 'same-origin' : undefined,
  });
}

export async function portalBlobFetch(path: string, token?: string | null): Promise<Response> {
  const baseUrl = getApiBaseUrl();
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const headers = buildRequestHeaders(token);

  return await fetch(`${baseUrl}${cleanPath}`, {
    headers,
    credentials: import.meta.client ? 'same-origin' : undefined,
  });
}

export function uploadWithProgress<T = any>(
  path: string,
  formData: FormData,
  options: {
    token?: string | null;
    onProgress?: (percent: number) => void;
  } = {},
): Promise<T> {
  const baseUrl = getApiBaseUrl();
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const headers = buildRequestHeaders(options.token);

  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', `${baseUrl}${cleanPath}`, true);
    xhr.withCredentials = true;

    Object.entries(headers).forEach(([k, v]) => {
      if (k.toLowerCase() !== 'content-type' && v) {
        xhr.setRequestHeader(k, v);
      }
    });

    if (xhr.upload && options.onProgress) {
      xhr.upload.onprogress = (ev) => {
        if (ev.lengthComputable && ev.total > 0) {
          options.onProgress?.(Math.min(100, Math.round((ev.loaded / ev.total) * 100)));
        }
      };
    }

    xhr.onload = () => {
      let parsed: any;
      try {
        parsed = JSON.parse(xhr.responseText || '{}');
      } catch {
        parsed = { message: xhr.statusText || 'Upload response parse error' };
      }
      if (xhr.status >= 200 && xhr.status < 300) {
        options.onProgress?.(100);
        resolve(parsed as T);
      } else {
        const err: any = new Error(parsed?.message || 'Upload failed');
        err.status = xhr.status;
        err.data = parsed;
        reject(err);
      }
    };

    xhr.onerror = () => {
      const err: any = new Error('Network error during file upload.');
      err.status = 0;
      err.data = { message: 'Network error during file upload.' };
      reject(err);
    };

    xhr.send(formData);
  });
}

export function getSocialAuthUrl(provider: string, persona: string, returnPath: string): string {
  const baseUrl = getApiBaseUrl();
  const hostname = getCurrentHostname();
  const redirectTo = import.meta.client ? `${window.location.origin}${returnPath}` : returnPath;
  return `${baseUrl}/api/auth/${encodeURIComponent(provider)}/redirect?persona=${encodeURIComponent(persona)}&hostname=${encodeURIComponent(hostname)}&redirect_to=${encodeURIComponent(redirectTo)}`;
}

export function resolveStorageUrl(path: string): string {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://')) return path;
  const clean = path.replace(/^\/+/, '');
  const storagePath = clean.startsWith('storage/') ? `/${clean}` : `/storage/${clean}`;
  const baseUrl = getApiBaseUrl();
  return `${baseUrl}${storagePath}`;
}
