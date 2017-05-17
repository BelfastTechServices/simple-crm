simple-crm web app
==============

# install

## set up MySQL database

```
sudo mysql -u root
CREATE DATABASE `simple-crm` CHARACTER SET utf8mb4;
CREATE USER 'simple-crm'@'localhost' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON `simple-crm` . * TO 'simple-crm'@'localhost';
FLUSH PRIVILEGES;
quit
```

## git instructions

```
sudo rm -rf simple-crm /var/www/simple-crm
git clone git@github.com:BelfastTechServices/simple-crm.git
```

## PHP-FPM pool

```
V=$(ls /etc/php | sort -V | tail -1); echo $V
sudo useradd --system --user-group --no-create-home --home-dir /var/www/simple-crm --shell /usr/sbin/nologin simple-crm
sudo adduser www-data simple-crm
printf '%s\n' '[simple-crm]' 'user = simple-crm' 'group = simple-crm' 'listen = /run/php/simple-crm.sock' 'listen.owner = www-data' 'listen.group = www-data' 'listen.mode = 0660' 'pm = ondemand' 'pm.max_children = 5' 'pm.process_idle_timeout = 60s' | sudo tee /etc/php/$V/fpm/pool.d/simple-crm.conf
sudo php-fpm$V -t && sudo systemctl reload php$V-fpm
```

## Site setup

```
nano simple-crm/simple-crm-ssl.conf
sudo cp simple-crm/simple-crm-ssl.conf /etc/apache2/sites-available/simple-crm-ssl.conf && sudo a2ensite simple-crm-ssl
sudo apache2ctl configtest && sudo systemctl restart apache2
sudo certbot --apache -d simple-crm.belfasttechservices.co.uk -d www.simple-crm.belfasttechservices.co.uk --agree-tos --no-redirect
```

## Site deployment

```
cp simple-crm/crm/config.sample.inc.php simple-crm/crm/config.inc.php && nano simple-crm/crm/config.inc.php
sudo cp -r simple-crm/crm/. /var/www/simple-crm/ && sudo chown chris:simple-crm -R /var/www/simple-crm
sudo find /var/www/simple-crm -type d -exec chmod 2750 {} \;
sudo find /var/www/simple-crm -type f -exec chmod 640 {} \;
sudo find /var/www/simple-crm/files -type d -exec chmod 2770 {} \;
```
