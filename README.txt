=============================================================================
SISTEMA DE BANCO DE SANGRE - ALTA DISPONIBILIDAD (HAProxy + Apache + MariaDB)
=============================================================================

Este documento detalla todas las instrucciones necesarias para montar la arquitectura de Alta Disponibilidad solicitada.

1. CONFIGURACIÓN DE LOS NODOS APACHE (Ej: WEB01 y WEB02)
--------------------------------------------------------
Asegúrate de que cada servidor Apache tenga instalado PHP y su extensión PDO (php-mysql).

En Ubuntu/Debian:
    sudo apt update
    sudo apt install apache2 php libapache2-mod-php php-mysql
    sudo systemctl enable apache2
    sudo systemctl restart apache2

Copia los archivos de este sistema (`db_config.php`, `index.php`, `funciones.php`, `salud.php`) en ambos nodos, específicamente en la ruta document root de Apache, por ejemplo `/var/www/html/`.

¡NO OLVIDES!: Modifica `db_config.php` en los dos nodos para que apunte a la IP de tu servidor MariaDB (variable `$host`).

2. CONFIGURACIÓN DE LA BASE DE DATOS (MARIADB)
----------------------------------------------
El servidor MariaDB debe ser completamente independiente para no atarlo a un solo nodo web y debe aceptar conexiones remotas de los dos nodos Apache.

En el servidor de Base de Datos:
    sudo apt install mariadb-server
    
    # Editar /etc/mysql/mariadb.conf.d/50-server.cnf
    # Cambiar 'bind-address = 127.0.0.1' por 'bind-address = 0.0.0.0'
    sudo systemctl restart mariadb

    # Entrar a MariaDB: sudo mysql -u root -p
    CREATE DATABASE banco_sangre;
    CREATE USER 'admin_banco'@'%' IDENTIFIED BY 'password_aqui';
    GRANT ALL PRIVILEGES ON banco_sangre.* TO 'admin_banco'@'%';
    FLUSH PRIVILEGES;

Importar el archivo `BANCO.SQL` a la base de datos `banco_sangre` suministrado.
    mysql -u admin_banco -p banco_sangre < BANCO.SQL

** ACERCA DE LAS SESIONES MÚLTIPLES **
El conflicto de sesiones al saltar entre el servidor WEB01 y WEB02 se ha mitigado inyectando un SessionHandler customizado directamente en `db_config.php`. Esta clase almacena las sesiones PHP dentro de la base de datos MariaDB (tabla `sys_sessions` que se crea automáticamente y de forma silenciosa la primera vez), para que cualquier nodo web sirva la misma sesión sin problemas.

3. CONFIGURACIÓN DEL BALANCEADOR DE CARGA (HAPROXY)
---------------------------------------------------
En una máquina separada al frente del clúster (el Balanceador):
    sudo apt update
    sudo apt install haproxy

Edita la configuración de HAProxy `/etc/haproxy/haproxy.cfg`:

    frontend banco_sangre_front
        bind *:80
        default_backend apache_nodos

    backend apache_nodos
        balance roundrobin
        
        # Check de salud configurado en base al archivo salud.php
        option httpchk GET /salud.php
        http-check expect status 200
        
        # Mantenimiento de Cookie Opcional
        cookie SERVERID insert indirect nocache
        
        server web01 192.168.1.101:80 check cookie web01
        server web02 192.168.1.102:80 check cookie web02

Nota: Cambia las IPs `192.168.1.101` y `192.168.1.102` por las IPs reales de tus nodos Apache en tu red local. 

4. PRUEBA DEL SISTEMA
---------------------
Para demostrar en clase el funcionamiento de la alta disponibilidad:
1. Ingresa a la IP del servidor HAProxy en el navegador (ejemplo: 192.168.1.200).
2. El sistema cargará el diseño Tailwind minimalista con español forzado en todas las vistas.
3. Observa en la parte inferior derecha (el footer oscuro) del panel la advertencia que indica dinámicamente:
   "Nodo atendiendo petición: [NombreDelHostname]". Si recargas forzosamente (Ctrl + F5), HAProxy rotará de WEB01 a WEB02.
4. Simula la caída de un servidor Apache deteniéndolo (`sudo systemctl stop apache2`). HAProxy confirmará por medio del `salud.php` que falló, y redirigirá sin inhabilitar servicio todo el flujo al nodo que permanece corriendo. Ninguna sesión de usuario o inserción a `banco_sangre` se perderá.
