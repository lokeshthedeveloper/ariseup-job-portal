import { defineEventHandler, getHeader, getRequestURL, proxyRequest } from 'h3';

export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event);
  const apiBase = String(config.apiUrl || 'http://localhost:8000').replace(/\/+$/, '');
  const rawPath = String(event.context.params?.path || '').replace(/^\/+/, '');
  const search = getRequestURL(event).search || '';
  const targetUrl = `${apiBase}/storage/${rawPath}${search}`;
  const host = getHeader(event, 'host') || '';

  return proxyRequest(event, targetUrl, {
    headers: host ? { host } : undefined,
  });
});
