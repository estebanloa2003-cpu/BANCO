#!/bin/bash

# =====================================================
# SCRIPTS DE INSTALACIÓN AUTOMATIZADA - BANCO DE SANGRE
# =====================================================
# Este archivo contiene scripts para cada servidor

echo "=========================================="
echo "SCRIPTS DE INSTALACIÓN - BANCO DE SANGRE"
echo "=========================================="

# =====================================================
# SCRIPT 1: INSTALACIÓN DE SERVIDOR HAPROXY
# =====================================================
install_haproxy() {
    echo "Instalando HAProxy..."
    
    sudo apt update
    sudo apt install -y haproxy
    
    # Hacer backup de configuración original
    sudo cp /etc/haproxy/haproxy.cfg /etc/haproxy/haproxy.cfg.backup
    
    # Copiar nueva configuración
    sudo cp haproxy.cfg /etc/haproxy/haproxy.cfg
    
    # Reiniciar servicio
    sudo systemctl enable haproxy
    sudo systemctl restart haproxy
    sudo systemctl status haproxy
    
    echo "HAProxy instalado y configurado!"
    echo "Accede a las estadísticas en: http://<IP>:8404/stats"
}

# =====================================================
# SCRIPT 2: INSTALACIÓN DE SERVIDORES APACHE (WEB01, WEB02)
# =====================================================
install_apache() {
    echo "Instalando Apache y PHP..."
    
    sudo apt update
    sudo apt install -y apache2 php libapache2-mod-php php-mysql php-cli php-common php-json php-mbstring
    
    # Habilitar módulos necesarios
    sudo a2enmod rewrite
    sudo a2enmod headers
    
    # Copiar archivos de la aplicación
    echo "Copiando archivos de la aplicación a /var/www/html/..."
    sudo cp ../db_config.php /var/www/html/
    sudo cp ../index.php /var/www/html/
    sudo cp ../funciones.php /var/www/html/
    sudo cp ../salud.php /var/www/html/
    
    # Configurar permisos
    sudo chown -R www-data:www-data /var/www/html/
    sudo chmod -R 755 /var/www/html/
    
    # Copiar VirtualHost
    sudo cp apache-virtualhost.conf /etc/apache2/sites-available/banco-sangre.conf
    sudo a2ensite banco-sangre.conf
    
    # Reiniciar Apache
    sudo systemctl enable apache2
    sudo systemctl restart apache2
    sudo systemctl status apache2
    
    echo "Apache instalado y configurado!"
    echo "IMPORTANTE: Edita /var/www/html/db_config.php con la IP de tu servidor MariaDB"
}

# =====================================================
# SCRIPT 3: INSTALACIÓN DE SERVIDOR MARIADB
# =====================================================
install_mariadb() {
    echo "Instalando MariaDB..."
    
    sudo apt update
    sudo apt install -y mariadb-server
    
    # Hacer backup de configuración original
    sudo cp /etc/mysql/mariadb.conf.d/50-server.cnf /etc/mysql/mariadb.conf.d/50-server.cnf.backup
    
    # Copiar nueva configuración
    sudo cp 50-server.cnf /etc/mysql/mariadb.conf.d/50-server.cnf
    
    # Reiniciar MariaDB
    sudo systemctl restart mariadb
    sudo systemctl enable mariadb
    
    echo ""
    echo "MariaDB instalado!"
    echo "Ahora ejecuta los siguientes comandos manualmente:"
    echo ""
    echo "1. Asegurar instalación:"
    echo "   sudo mysql_secure_installation"
    echo ""
    echo "2. Crear base de datos y usuario:"
    echo "   sudo mysql -u root -p"
    echo "   CREATE DATABASE banco_sangre;"
    echo "   CREATE USER 'admin_banco'@'%' IDENTIFIED BY 'TuPasswordAqui';"
    echo "   GRANT ALL PRIVILEGES ON banco_sangre.* TO 'admin_banco'@'%';"
    echo "   FLUSH PRIVILEGES;"
    echo "   EXIT;"
    echo ""
    echo "3. Importar base de datos:"
    echo "   mysql -u admin_banco -p banco_sangre < ../BANCO.SQL"
    echo ""
}

# =====================================================
# SCRIPT 4: VERIFICACIÓN DE SERVICIOS
# =====================================================
check_services() {
    echo "Verificando servicios..."
    
    if command -v haproxy &> /dev/null; then
        echo "✓ HAProxy: $(haproxy -v | head -n1)"
        sudo systemctl status haproxy --no-pager | grep Active
    fi
    
    if command -v apache2 &> /dev/null; then
        echo "✓ Apache: $(apache2 -v | head -n1)"
        sudo systemctl status apache2 --no-pager | grep Active
    fi
    
    if command -v mysql &> /dev/null; then
        echo "✓ MariaDB: $(mysql --version)"
        sudo systemctl status mariadb --no-pager | grep Active
    fi
}

# =====================================================
# MENÚ PRINCIPAL
# =====================================================
echo ""
echo "Selecciona una opción:"
echo "1) Instalar HAProxy (Balanceador)"
echo "2) Instalar Apache + PHP (Nodos Web)"
echo "3) Instalar MariaDB (Base de Datos)"
echo "4) Verificar servicios instalados"
echo "5) Salir"
echo ""
read -p "Opción: " option

case $option in
    1) install_haproxy ;;
    2) install_apache ;;
    3) install_mariadb ;;
    4) check_services ;;
    5) exit 0 ;;
    *) echo "Opción inválida" ;;
esac
