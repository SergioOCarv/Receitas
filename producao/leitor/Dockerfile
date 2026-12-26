# Conteineres "leitor" (passos 53 e 54) e "porteiro" (C-116): posts do Instagram num Chromium sem tela e a
# fala dos videos do YouTube pelo yt-dlp, que usa o proprio Node para o JavaScript do YouTube.
# A versao do navegador e a do playwright-core, fixada no package-lock.json.
FROM node:24-bookworm-slim
WORKDIR /leitor
ENV NODE_ENV=production PLAYWRIGHT_BROWSERS_PATH=/navegador
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund \
 && npx playwright-core install --with-deps --only-shell chromium \
 && apt-get install -y --no-install-recommends python3 ca-certificates \
 && rm -rf /var/lib/apt/lists/* /root/.npm
# Se o YouTube parar de responder, trocar pela versao nova: https://github.com/yt-dlp/yt-dlp/releases
ADD --chmod=755 --checksum=sha256:64dc23fcd1838b1c085d20b4e60c63add7d8847f93348f58f28dc91ddf9a07cf \
  https://github.com/yt-dlp/yt-dlp/releases/download/2026.12.12/yt-dlp /usr/local/bin/yt-dlp
COPY *.mjs ./
USER node
CMD ["node", "servidor.mjs"]
