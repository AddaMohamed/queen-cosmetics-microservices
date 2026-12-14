// CI/CD QUEEN sur le PC qui héberge le site : à chaque commit sur main, tests puis mise en ligne.
pipeline {
    agent any

    options {
        timeout(time: 45, unit: 'MINUTES')
        disableConcurrentBuilds()
    }

    // Jenkins interroge GitHub : rien à ouvrir vers Internet (pas de webhook).
    triggers { pollSCM('H/2 * * * *') }

    environment {
        // shortcut: chemins de ce PC (Docker Desktop installé pour l'utilisateur adam) ; à changer sur une autre machine
        DOCKER_BIN = 'C:\\Users\\adam\\AppData\\Local\\Programs\\DockerDesktop\\resources'
        PATH = "${DOCKER_BIN}\\bin;${env.PATH}"
        DOCKER_CONFIG = "${env.WORKSPACE}\\.docker"
        // Secrets et adresses du site en ligne : hors de Git
        LIVE_ENV = 'C:\\xampp\\htdocs\\queen-cosmetics-microservices\\.env.tunnel'
    }

    stages {
        stage('Préparer Docker') {
            steps {
                // Le service Jenkins ne voit pas les plugins (compose, buildx) de Docker Desktop : on les déclare
                powershell 'New-Item -ItemType Directory -Force $env:DOCKER_CONFIG | Out-Null; @{ cliPluginsExtraDirs = @("$env:DOCKER_BIN\\cli-plugins") } | ConvertTo-Json | Set-Content -Encoding ascii "$env:DOCKER_CONFIG\\config.json"'
            }
        }
        stage('Tests') {
            steps {
                bat '"C:\\Program Files\\Git\\bin\\sh.exe" scripts/ci.sh'
            }
        }
        stage('Mise en ligne') {
            when { expression { env.GIT_BRANCH == 'origin/main' } }
            steps {
                // Sans les tunnels ni les bases : l'adresse du site ne change pas, les données restent.
                bat 'docker compose -p queentest --env-file "%LIVE_ENV%" -f docker-compose.yml -f docker-compose.tunnel.yml up -d --build --wait --no-deps gateway identite favoris avis catalogue packs commandes medias contenu finances frontend'
            }
        }
    }
}
