# Déploiement gratuit Render + Neon

Guide pas à pas pour mettre Smart Finance Manager en ligne.

## 1. Base de données Neon (déjà faite)

| Élément | Valeur |
|---|---|
| Projet Neon | `smart-finance-manager` |
| ID | `purple-haze-06615616` |
| Région | `aws-eu-central-1` (Francfort) |
| Base | `neondb` (schéma + données importés depuis votre PostgreSQL local) |

⚠️ Le projet Neon `qos` (`billowing-star-48602603`) n'est pas concerné.

Récupérer la chaîne de connexion (elle est secrète, ne pas la committer) :

```powershell
neon connection-string --project-id purple-haze-06615616
```

ou depuis la console : https://console.neon.tech → projet `smart-finance-manager` → **Connect**.

## 2. Mettre le code sur GitHub

Le dépôt existe déjà : `https://github.com/salwagad/finance-manager`.

- `.gitignore` exclut `ai-service/.env` (clé Groq) et les logs : **ne jamais committer les secrets**.
- Fichiers de déploiement à pousser : `Dockerfile`, `docker-entrypoint.sh`, `.dockerignore`, `ai-service/Dockerfile`, `ai-service/.dockerignore`, `render.yaml`, `docs/`.

```powershell
cd C:\smart-finance-manager
git add .
git commit -m "Déploiement Render + Neon"
git push
```

## 3. Créer les services sur Render

1. Créez un compte sur https://render.com (gratuit, connexion GitHub).
2. **New → Blueprint**, sélectionnez le dépôt `finance-manager`.
3. Render lit `render.yaml` et propose deux services web gratuits :
   - `smart-finance-app` (PHP + Apache)
   - `smart-finance-ai` (Python FastAPI)
4. Renseignez les variables demandées :
   - `DATABASE_URL` (service PHP) → collez l'URL Neon du point 1
   - `GROQ_API_KEY` (service IA) → votre clé Groq
   - `AGENT_SECRET` est généré automatiquement et partagé entre les deux services.
5. Cliquez **Apply / Deploy**.

### URLs

Si les noms sont disponibles, vous obtenez :

- App : `https://smart-finance-app.onrender.com`
- IA : `https://smart-finance-ai.onrender.com`

Si Render ajoute un suffixe (nom déjà pris), corrigez dans le dashboard :

- service PHP : `AGENT_SERVICE_URL` = URL réelle du service IA
- service IA : `APP_URL` et `PHP_TOOLS_URL` = URL réelle du service PHP + `/api/tools.php`

## 4. Vérifier le déploiement

1. Ouvrez `https://smart-finance-app.onrender.com/pages/login.php`
2. Connectez-vous (admin@gmail.com / admin123) puis changez le mot de passe.
3. Ouvrez une fois l'URL du service IA (`/health` doit répondre `{"status":"ok","groq":true}`) avant d'utiliser l'Assistant IA.

## 5. Limites de l'offre gratuite (à connaître)

| Limite | Conséquence |
|---|---|
| Mise en veille après 15 min d'inactivité | Premier chargement lent (~30–60 s) |
| Service IA en veille | Le premier appel de l'assistant peut dépasser le délai de 30 s : ouvrez `/health` avant |
| Disque éphémère | Les fichiers uploadés et les sessions sont perdus au redéploiement |
| `mail()` indisponible | Les e-mails d'activation/invitation ne partent pas (à remplacer par un service SMTP) |
| Neon suspend la base inactive | Reconnexion automatique, léger délai au réveil |

## 6. Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| « Erreur de connexion » | `DATABASE_URL` absente/incorrecte | Vérifier la variable sur Render (sslmode=require) |
| Assistant : 403 | `AGENT_SECRET` différent entre PHP et Python | Les deux services doivent utiliser le même groupe `smart-finance-secrets` |
| Assistant : timeout | Service IA endormi | Ouvrir l'URL `/health` du service IA |
| Page blanche | Logs Apache/PHP | Render → service → **Logs** |
