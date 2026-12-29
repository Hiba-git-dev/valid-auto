# ValidAuto

Chaîne DevOps et CI/CD pour l'application ValidAuto (backend Laravel 10, frontend Next.js 15, MySQL 8.4, Nginx et Mailpit).

## Flux CI/CD

```mermaid
flowchart LR
  Issue --> Branche --> PR --> CI[CI + sécurité] --> Revue --> Main[main]
  Main --> GHCR --> Deploy[Compose + tests de fumée]
```

## Démarrage rapide (Docker Compose)

1. Copier le fichier d'environnement à la racine :
   ```bash
   cp .env.docker.example .env
   ```
2. Générer une clé Laravel dans `.env` (`APP_KEY=base64:...`) :
   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```
   Puis coller le résultat dans `APP_KEY=` et personnaliser `DB_PASSWORD` / `DB_ROOT_PASSWORD`.
3. Lancer les services :
   ```bash
   docker compose up --build
   ```
4. Accès locaux :
   - **Frontend** : http://localhost:3000
   - **API Backend (Nginx)** : http://localhost:8080
   - **Mailpit (e-mails de test)** : http://localhost:8025

## Rôles de l'équipe

| Membre | Rôle | Issues | Relecteur |
| :--- | :--- | :--- | :--- |
| Hiba | Dépôt et frontend | 1, 2, 3, 4 | Fadoua |
| Responsable Backend & Docker | Backend et Docker | 5, 6, 7, 8 | Saad |
| Fadoua | Tests et intégration continue | 9, 10, 11 | Hiba |
| Saad | Livraison, sécurité et déploiement | 12, 13, 14, 15 | Responsable Backend & Docker |

## Retour arrière (Rollback)

Pour redéployer une ancienne version déjà publiée sur GHCR :

1. Récupérer le **SHA complet** (40 caractères) de la version cible dans **Packages** ou dans l'historique des commits.
2. Aller dans **Actions → Deploy → Run workflow**.
3. Coller le SHA complet dans le champ `sha` puis cliquer sur **Run workflow**.

Les images `ghcr.io/<repo>-backend:<sha>` et `ghcr.io/<repo>-frontend:<sha>` sont alors tirées et redémarrées avec les tests de fumée.

## Auteur d'origine

Le code d'origine de l'application ValidAuto a été réalisé par **Ali Mejber** (visible dans l'historique Git).
