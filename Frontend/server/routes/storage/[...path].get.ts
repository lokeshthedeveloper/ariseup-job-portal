import { createError, defineEventHandler, getHeader, getRequestURL, proxyRequest } from 'h3';

export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event);
  const apiBase = String(config.apiUrl || 'http://nginx').replace(/\/+$/, '');
  const rawPath = String(event.context.params?.path || '').replace(/^\/+/, '');

  let decodedPath: string;
  try {
    decodedPath = decodeURIComponent(rawPath);
  } catch {
    throw createError({ statusCode: 400, statusMessage: 'Invalid storage path' });
  }

  const hasTraversalSegment = (value: string) =>
    value
      .replace(/\\/g, '/')
      .split('/')
      .some((seg) => seg === '.' || seg === '..');

  if (
    !rawPath ||
    decodedPath.includes('\0') ||
    decodedPath.includes('\\') ||
    rawPath.includes('\\') ||
    hasTraversalSegment(rawPath) ||
    hasTraversalSegment(decodedPath)
  ) {
    throw createError({ statusCode: 400, statusMessage: 'Invalid storage path' });
  }

  const search = getRequestURL(event).search || '';
  const targetUrl = `${apiBase}/storage/${rawPath}${search}`;
  const host = getHeader(event, 'host') || '';

  return proxyRequest(event, targetUrl, {
    headers: host ? { host } : undefined,
  });
});
