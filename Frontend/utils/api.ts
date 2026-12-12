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
      const q = new URLSearchParams(window.location.search).get('preview_host');
      if (q && q.trim()) {
        return q.trim().split(':')[0];
      }
    } catch {
      // ignore URL error
    }
  }

  try {
    const event = useRequestEvent();
    const host =
      event?.node?.req?.headers?.host ||
      (event?.node?.req?.headers?.[':authority'] as string | undefined);

    if (host) {
      return host.split(':')[0];
    }
  } catch {
    // Fallback to client window lookup
  }

  if (import.meta.client) {
    return window.location.hostname || 'localhost';
  }

  return 'localhost';
}

export function getApiBaseUrl(): string {
  const config = useRuntimeConfig();
  return (
    (import.meta.server ? config.apiUrl : config.public.apiUrl) ||
    config.public.apiUrl ||
    'http://localhost:8000'
  );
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
  const baseUrl = getApiBaseUrl().replace(/\/$/, '');
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const hostname = getCurrentHostname();

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Portal-Hostname': hostname,
    ...(options.headers || {}),
  };

  if (options.token) {
    headers.Authorization = `Bearer ${options.token}`;
  }

  return await $fetch<T>(`${baseUrl}${cleanPath}`, {
    method: options.method || 'GET',
    query: options.query,
    body: options.body,
    headers,
  });
}
