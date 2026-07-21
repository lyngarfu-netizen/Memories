const CACHE_NAME = 'gallery-app-v1';

self.addEventListener('install', (event) => {
  console.log('Service Worker: Installed');
});

self.addEventListener('activate', (event) => {
  console.log('Service Worker: Activated');
});

self.addEventListener('fetch', (event) => {
  // Biarkan request terus ke server (sebab kita guna PHP/Database)
  event.respondWith(fetch(event.request));
});