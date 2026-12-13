# QUEEN Cosmetics - microservices

Règles de l'équipe et de l'IA : [REGLES-IA.md](REGLES-IA.md).

## Démarrer

```bash
cp .env.example .env      # puis remplacer chaque "changer-moi"
docker compose up -d
curl http://localhost:8000/health
```

Au premier démarrage, PostgreSQL crée pour chaque service un rôle `queen_<service>`,
sa base `queen_<service>` et sa base de test `queen_<service>_test` (8 services ;
`medias` n'a pas de base). Un service ne peut se connecter qu'à ses propres bases.
Les tables sont créées par les migrations de chaque service
(voir `docs/postgresql-microservices.sql`).

Pour repartir d'une base vide : `docker compose down -v` (supprime les données).
