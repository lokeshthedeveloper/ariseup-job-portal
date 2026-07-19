import { computed } from 'vue';

export const useBackendUrl = () => {
  return computed(() => {
    let host = 'localhost';
    let protocol = 'http:';

    if (import.meta.server) {
      try {
        const event = useRequestEvent();
        if (event) {
          const rawHost = event.node.req.headers.host || (event.node.req.headers[':authority'] as string);
          if (rawHost) {
            host = rawHost.split(':')[0];
          }
        }
      } catch (e) {
        // Fallback
      }
    } else if (import.meta.client) {
      host = window.location.hostname;
      protocol = window.location.protocol;
    }

    if (host === 'localhost' || host === '127.0.0.1') {
      return 'http://localhost:8000';
    }

    return `${protocol}//${host}:8000`;
  });
};
