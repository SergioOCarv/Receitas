# Conteiner "leitor" (passos 53 e 54): abre posts do Instagram num Chromium sem tela.
# A versao do navegador e a do playwright-core, fixada no package-lock.json.
FROM node:24-bookworm-slim
WORKDIR /leitor
ENV NODE_ENV=production PLAYWRIGHT_BROWSERS_PATH=/navegador
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund \
 && npx playwright-core install --with-deps --only-shell chromium \
 && rm -rf /var/lib/apt/lists/* /root/.npm
COPY *.mjs ./
USER node
CMD ["node", "servidor.mjs"]
