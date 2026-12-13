# Frontend Next.js 16 (copie du projet actuel), port 3000.
#
# `next build` se fait AU DÉMARRAGE du conteneur, pas dans l'image : le layout lit le thème
# (src/lib/themeServer.js, 'use cache') pendant le build, il faut donc que la Gateway réponde.
# NEXT_PUBLIC_API_URL (adresse vue par le navigateur) est lue à ce moment-là.
FROM node:22-alpine

WORKDIR /app
ENV NEXT_TELEMETRY_DISABLED=1 \
    PORT=3000 \
    HOSTNAME=0.0.0.0

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN chown -R node:node /app
USER node

EXPOSE 3000
CMD ["sh", "-c", "npm run build && exec npm start"]
