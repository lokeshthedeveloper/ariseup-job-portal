export default defineNitroPlugin((nitroApp) => {
  if (!import.meta.dev && process.env.NODE_ENV === 'production') {
    return;
  }

  nitroApp.hooks.hook('render:html', (html) => {
    html.head = html.head.map((chunk) =>
      chunk.replace(
        /<link([^>]*?)href="(\/_nuxt\/[^"?]+\.css)"([^>]*)>/gi,
        '<link$1href="$2?direct"$3>',
      ),
    );
  });
});
