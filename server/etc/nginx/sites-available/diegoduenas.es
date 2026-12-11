server {
    listen 80;
    listen [::]:80;
    server_name diegoduenas.es www.diegoduenas.es;
    location ^~ /.well-known/acme-challenge/ { root /var/www/letsencrypt; default_type text/plain; }
    location / { return 301 https://diegoduenas.es$request_uri; }
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    http2 on;
    server_name diegoduenas.es www.diegoduenas.es;

    ssl_certificate     /etc/letsencrypt/live/diegoduenas.es/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/diegoduenas.es/privkey.pem;

    root /var/www/diegoduenas.es/public;
    index index.html;
    client_max_body_size 512k;
    server_tokens off;
    access_log /var/log/nginx/diegoduenas.access.log;
    error_log  /var/log/nginx/diegoduenas.error.log;

    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;

    location ^~ /.well-known/acme-challenge/ { root /var/www/letsencrypt; default_type text/plain; }
    location ~ /\.(?!well-known/) { deny all; }

    location = /process.php {
        limit_req zone=dd_contact burst=2 nodelay;
        limit_req zone=dd_contact_all burst=5 nodelay;
        limit_req_status 429;
        fastcgi_hide_header X-Powered-By;
        limit_except POST { deny all; }
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/process.php;
        fastcgi_pass unix:/run/php/php8.4-fpm-diegoduenas.sock;
    }
    location ~ \.php$ { return 404; }

    location / {
        try_files $uri $uri/ =404;
    }

    location ~* \.(?:css|js|jpe?g|png|gif|webp|svg|ico|woff2?|ttf|eot|otf)$ {
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }
}
