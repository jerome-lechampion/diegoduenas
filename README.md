# diegoduenas.es

Site vitrine statique de diegoduenas.es (une page HTML et un formulaire de contact en PHP).

## Hébergement

Depuis le 2026-12-10, le site est servi par un VPS OVH (Debian 13, nginx, PHP-FPM 8.4), partagé avec tuorigenentrena.com, et non plus par l'hébergement mutualisé OVH.

| | |
|---|---|
| Racine du site | `/var/www/diegoduenas.es/public` (utilisateur système `diegoduenas`) |
| Config du formulaire | `/var/www/diegoduenas.es/contact-config.php`, hors de la racine web et hors du dépôt |
| Logs | `/var/log/nginx/diegoduenas.*.log`, `/var/www/diegoduenas.es/logs/` |
| Certificat | Let's Encrypt pour `diegoduenas.es` et `www.diegoduenas.es`, renouvelé automatiquement |
| DNS | zone chez OVH ; `@` pointe vers le VPS, `www` est un alias de `@` |

## Contenu

- `index.html`, `css/`, `js/`, `img/`, `fonts/`, `ionicons/` : le site
- `process.php` : traitement du formulaire de contact
- `server/` : configuration du serveur, à ne pas déployer dans la racine web

## Formulaire de contact

`js/custom.js` envoie le formulaire en POST à `process.php`, qui :

- valide les champs (nom, e-mail, message obligatoires) ;
- envoie le message à l'adresse définie dans `contact-config.php`, avec `noreply@diegoduenas.es` comme expéditeur et l'adresse du visiteur en réponse ;
- limite les envois à 50 par jour au total ; nginx limite en plus à 2 par minute et par visiteur.

L'adresse du destinataire n'est pas dans le dépôt, qui est public. Sur le serveur, elle est dans `contact-config.php`, sur le modèle de `server/contact-config.example.php`.

Les e-mails partent par le relais SMTP Mailjet, configuré sur le serveur (`/etc/msmtprc`). Le domaine diegoduenas.es y est validé (DKIM et SPF publiés dans la zone DNS).

## Déploiement

Depuis la racine du dépôt :

```sh
rsync -rlc --exclude=.git --exclude=.gitignore --exclude=README.md --exclude=server/ \
  ./ debian@57.128.185.216:/tmp/diegoduenas/
ssh debian@57.128.185.216 'sudo rsync -rlc --chown=diegoduenas:diegoduenas /tmp/diegoduenas/ /var/www/diegoduenas.es/public/ && rm -rf /tmp/diegoduenas'
```
