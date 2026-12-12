import axios from 'axios';

const api = axios.create({
  headers: {
    'X-Requested-With': 'XMLHttpRequest',
  },
});

// Automatically attach the CSRF token to every request
api.interceptors.request.use(
  (config) => {
    const token = document.head.querySelector('meta[name="csrf-token"]');
    if (token) {
      config.headers['X-CSRF-TOKEN'] = token.content;
    } else {
      console.warn('CSRF token meta tag not found.');
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  },
);

export default api;
