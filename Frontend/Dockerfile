# Stage 1: Install Linux Node dependencies (also used by docker-compose.dev.yml for fast nuxt dev)
FROM node:20-alpine AS deps

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

# Stage 2: Build production Nuxt 3 SSR + static client assets
FROM deps AS builder

COPY . .

# Build with empty public API URL so browser bundles ALWAYS issue relative same-origin /api requests
ENV NODE_ENV=production
ENV NUXT_API_URL=http://nginx
ENV NUXT_PUBLIC_API_URL=
RUN npm run build

# Stage 2: Minimal production Nitro SSR runtime
FROM node:20-alpine AS runner

WORKDIR /app

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3000

COPY --from=builder --chown=node:node /app/.output ./.output
COPY --from=builder --chown=node:node /app/package.json ./package.json

USER node

EXPOSE 3000

HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=3 \
    CMD node -e "fetch('http://127.0.0.1:' + (process.env.PORT || 3000) + '/').then(r => process.exit(r.status >= 500 ? 1 : 0)).catch(() => process.exit(1))"

CMD ["node", ".output/server/index.mjs"]
