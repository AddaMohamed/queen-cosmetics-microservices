# Événements

Flux Redis `queen.<service>`, champ `event` :
`{"id": "uuid", "type": "...", "version": 1, "occurred_at": "ISO 8601", "data": {...}}`

## identite (`queen.identite`)

| type | data |
|---|---|
| utilisateur.modifie | utilisateur_id, nom, email, image |
| utilisateur.anonymise | utilisateur_id, nom, email |
| utilisateur.supprime | utilisateur_id |

Les événements des autres services sont listés dans REGLES-IA.md.
