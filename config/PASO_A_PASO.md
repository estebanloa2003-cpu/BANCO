# 🏥 SISTEMA DE BANCO DE SANGRE - GUÍA DE INSTALACIÓN COMPLETA

## 📋 Requisitos Previos

Necesitarás **3 máquinas virtuales o servidores** con Ubuntu Server 20.04+ o Debian 11+:

- **Servidor 1**: HAProxy (Balanceador de Carga)
- **Servidor 2**: Apache WEB01 (Nodo Web 1)
- **Servidor 3**: Apache WEB02 (Nodo Web 2)
- **Servidor 4**: MariaDB (Base de Datos) - Opcional si tienes recursos, sino usar WEB01 o WEB02

### Arquitectura del Sistema

```
                        INTERNET
                            |
                    ┌───────┴────────┐
                    │   HAProxy      │
                    │ 192.168.1.100  │
                    │   (Puerto 80)  │
                    └───────┬────────┘
                            │
            ┌───────────────┴───────────────┐
            │                               │
    ┌───────┴────────┐             ┌───────┴────────┐
    │  Apache WEB01  │             │  Apache WEB02  │
    │ 192.168.1.101  │             │ 192.168.1.102  │
    │  (Puerto 80)   │             │  (Puerto 80)   │
    └───────┬────────┘             └───────┬────────┘
            │                               │
            └───────────────┬───────────────┘
                            │
                    ┌───────┴────────┐
                    │    MariaDB     │
                    │ 192.168.1.103  │
                    │  (Puerto 3306) │
                    └────────────────┘
```

---

## 🚀 INSTALACIÓN PASO A PASO

### PASO 1: Configurar el Servidor de Base de Datos (MariaDB)

**En el servidor destinado a MariaDB (192.168.1.103):**

#### 1.1 Actualizar el Sistema

```bash
sudo apt update && sudo apt upgrade -y
```

#### 1.2 Instalar MariaDB

```bash
sudo apt install mariadb-server -y
```

#### 1.3 Asegurar la Instalación

```bash
sudo mysql_secure_installation
```

Responde a las preguntas:
- Set root password? **Y** (establece una contraseña segura)
- Remove anonymous users? **Y**
- Disallow root login remotely? **Y**
- Remove test database? **Y**
- Reload privilege tables? **Y**

#### 1.4 Configurar para Aceptar Conexiones Remotas

```bash
# Hacer backup del archivo original
sudo cp /etc/mysql/mariadb.conf.d/50-server.cnf /etc/mysql/mariadb.conf.d/50-server.cnf.backup

# Editar el archivo de configuración
sudo nano /etc/mysql/mariadb.conf.d/50-server.cnf
```

**O usar el archivo proporcionado:**

```bash
sudo cp 50-server.cnf /etc/mysql/mariadb.conf.d/50-server.cnf
```

**Buscar la línea:**
```
bind-address = 127.0.0.1
```

**Cambiarla por:**
```
bind-address = 0.0.0.0
```

Guardar y salir (Ctrl+O, Enter, Ctrl+X).

#### 1.5 Reiniciar MariaDB

```bash
sudo systemctl restart mariadb
sudo systemctl enable mariadb
```

#### 1.6 Crear Base de Datos y Usuario

```bash
sudo mysql -u root -p
```

**Dentro de MariaDB, ejecutar:**

```sql
CREATE DATABASE banco_sangre CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'admin_banco'@'%' IDENTIFIED BY 'Password123!';

GRANT ALL PRIVILEGES ON banco_sangre.* TO 'admin_banco'@'%';

FLUSH PRIVILEGES;

EXIT;
```

**⚠️ IMPORTANTE:** Cambia `'Password123!'` por una contraseña segura.

#### 1.7 Importar el Esquema de Base de Datos

Copia el archivo `BANCO.SQL` al servidor y ejecuta:

```bash
mysql -u admin_banco -p banco_sangre < BANCO.SQL
```

Ingresa la contraseña que estableciste para `admin_banco`.

#### 1.8 Verificar la Instalación

```bash
sudo systemctl status mariadb
```

Deberías ver `active (running)` en verde.

---

### PASO 2: Configurar los Servidores Apache (WEB01 y WEB02)

**Repetir estos pasos en AMBOS servidores Apache (192.168.1.101 y 192.168.1.102):**

#### 2.1 Actualizar el Sistema

```bash
sudo apt update && sudo apt upgrade -y
```

#### 2.2 Instalar Apache y PHP

```bash
sudo apt install apache2 php libapache2-mod-php php-mysql php-cli php-common php-json php-mbstring -y
```

#### 2.3 Habilitar Módulos de Apache

```bash
sudo a2enmod rewrite
sudo a2enmod headers
```

#### 2.4 Copiar los Archivos de la Aplicación

```bash
# Crear directorio si no existe
sudo mkdir -p /var/www/html

# Copiar archivos (ajusta la ruta según donde tengas los archivos)
sudo cp db_config.php /var/www/html/
sudo cp index.php /var/www/html/
sudo cp funciones.php /var/www/html/
sudo cp salud.php /var/www/html/
```

**O usando SCP desde tu máquina local:**

```bash
scp db_config.php index.php funciones.php salud.php usuario@192.168.1.101:/tmp/
```

Luego en el servidor:

```bash
sudo mv /tmp/*.php /var/www/html/
```

#### 2.5 Configurar Permisos

```bash
sudo chown -R www-data:www-data /var/www/html/
sudo chmod -R 755 /var/www/html/
```

#### 2.6 Configurar la Conexión a la Base de Datos

```bash
sudo nano /var/www/html/db_config.php
```

**Modificar las siguientes líneas con los datos de tu servidor MariaDB:**

```php
$host = '192.168.1.103';  // IP de tu servidor MariaDB
$user = 'admin_banco';
$pass = 'Password123!';   // La contraseña que estableciste
$db = 'banco_sangre';
```

Guardar y salir.

#### 2.7 Copiar VirtualHost (Opcional pero Recomendado)

```bash
sudo cp apache-virtualhost.conf /etc/apache2/sites-available/banco-sangre.conf
sudo a2ensite banco-sangre.conf
```

#### 2.8 Reiniciar Apache

```bash
sudo systemctl restart apache2
sudo systemctl enable apache2
```

#### 2.9 Verificar la Instalación

```bash
sudo systemctl status apache2
```

#### 2.10 Probar el Servidor Web

Abre un navegador y visita:
- `http://192.168.1.101` (WEB01)
- `http://192.168.1.102` (WEB02)

Deberías ver la aplicación del banco de sangre funcionando.

#### 2.11 Verificar el Health Check

Visita en el navegador:
- `http://192.168.1.101/salud.php`
- `http://192.168.1.102/salud.php`

Deberías ver la palabra `OK` si todo está configurado correctamente.

---

### PASO 3: Configurar el Balanceador de Carga (HAProxy)

**En el servidor destinado a HAProxy (192.168.1.100):**

#### 3.1 Actualizar el Sistema

```bash
sudo apt update && sudo apt upgrade -y
```

#### 3.2 Instalar HAProxy

```bash
sudo apt install haproxy -y
```

#### 3.3 Hacer Backup de la Configuración Original

```bash
sudo cp /etc/haproxy/haproxy.cfg /etc/haproxy/haproxy.cfg.backup
```

#### 3.4 Configurar HAProxy

```bash
sudo nano /etc/haproxy/haproxy.cfg
```

**O copiar el archivo proporcionado:**

```bash
sudo cp haproxy.cfg /etc/haproxy/haproxy.cfg
```

**⚠️ IMPORTANTE:** Edita las IPs de los servidores backend:

```bash
sudo nano /etc/haproxy/haproxy.cfg
```

**Buscar sección `backend apache_nodos` y modificar:**

```
server web01 192.168.1.101:80 check cookie web01 inter 2000 rise 2 fall 3
server web02 192.168.1.102:80 check cookie web02 inter 2000 rise 2 fall 3
```

Cambia `192.168.1.101` y `192.168.1.102` por las IPs reales de tus servidores Apache.

#### 3.5 Verificar la Configuración

```bash
sudo haproxy -c -f /etc/haproxy/haproxy.cfg
```

Deberías ver: `Configuration file is valid`

#### 3.6 Reiniciar HAProxy

```bash
sudo systemctl restart haproxy
sudo systemctl enable haproxy
```

#### 3.7 Verificar el Estado

```bash
sudo systemctl status haproxy
```

#### 3.8 Acceder a las Estadísticas de HAProxy

Abre un navegador y visita:

```
http://192.168.1.100:8404/stats
```

Usuario: `admin`  
Contraseña: `admin123`

**⚠️ IMPORTANTE:** Cambia estas credenciales en producción editando `haproxy.cfg`.

---

## 🧪 PASO 4: Pruebas y Verificación

### 4.1 Probar el Balanceo de Carga

Abre un navegador y accede a:

```
http://192.168.1.100
```

Deberías ver la aplicación del banco de sangre. **Fíjate en el footer** (parte inferior de la página) donde indica el nombre del servidor que está atendiendo la petición (WEB01 o WEB02).

Recarga la página varias veces (Ctrl+F5) y observa cómo cambia entre WEB01 y WEB02.

### 4.2 Probar Alta Disponibilidad

**En uno de los servidores Apache (ej. WEB01):**

```bash
sudo systemctl stop apache2
```

Regresa al navegador y recarga la página. La aplicación debería seguir funcionando, ahora servida únicamente por WEB02.

Revisa las estadísticas de HAProxy (`http://192.168.1.100:8404/stats`) y verás que WEB01 aparece como "DOWN" en rojo.

**Restaurar el servidor:**

```bash
sudo systemctl start apache2
```

Después de unos segundos, WEB01 volverá a aparecer como "UP" en verde en las estadísticas.

### 4.3 Probar la Persistencia de Sesiones

1. Accede a la aplicación: `http://192.168.1.100`
2. Realiza algunas operaciones (búsqueda de donantes, registro, etc.)
3. Las sesiones se almacenan en la base de datos MariaDB
4. Aunque cambies de servidor (WEB01 ↔ WEB02), tu sesión se mantendrá

---

## 📊 Monitoreo y Logs

### Ver Logs de HAProxy

```bash
sudo tail -f /var/log/haproxy.log
```

Si no ves logs, configura rsyslog:

```bash
sudo nano /etc/rsyslog.d/49-haproxy.conf
```

Agregar:

```
$ModLoad imudp
$UDPServerRun 514
local0.* /var/log/haproxy.log
```

Reiniciar:

```bash
sudo systemctl restart rsyslog
sudo systemctl restart haproxy
```

### Ver Logs de Apache (en cada nodo)

```bash
# Errores
sudo tail -f /var/log/apache2/error.log

# Accesos
sudo tail -f /var/log/apache2/access.log
```

### Ver Logs de MariaDB

```bash
sudo tail -f /var/log/mysql/error.log
```

---

## 🔧 Solución de Problemas

### Problema: No puedo conectar a la base de datos

**Verificar:**

1. MariaDB está corriendo:
   ```bash
   sudo systemctl status mariadb
   ```

2. Puerto 3306 está abierto:
   ```bash
   sudo netstat -tulpn | grep 3306
   ```

3. Firewall permite conexiones:
   ```bash
   sudo ufw allow 3306/tcp
   ```

4. Probar conexión desde servidor Apache:
   ```bash
   mysql -h 192.168.1.103 -u admin_banco -p
   ```

### Problema: HAProxy muestra servidores DOWN

**Verificar:**

1. Archivo `salud.php` existe y es accesible:
   ```bash
   curl http://192.168.1.101/salud.php
   curl http://192.168.1.102/salud.php
   ```

2. Apache está corriendo en los nodos:
   ```bash
   sudo systemctl status apache2
   ```

3. Firewall permite tráfico HTTP:
   ```bash
   sudo ufw allow 80/tcp
   ```

### Problema: Las sesiones no persisten

**Verificar:**

1. La tabla `sys_sessions` existe en la base de datos:
   ```sql
   USE banco_sangre;
   SHOW TABLES LIKE 'sys_sessions';
   ```

2. El archivo `db_config.php` incluye el código del SessionHandler personalizado

---

## 📝 Checklist Final

- [ ] MariaDB instalado y corriendo
- [ ] Base de datos `banco_sangre` creada e importada
- [ ] Usuario `admin_banco` creado con permisos
- [ ] MariaDB acepta conexiones remotas (bind-address = 0.0.0.0)
- [ ] Apache instalado en WEB01 y WEB02
- [ ] Archivos de aplicación copiados en ambos nodos
- [ ] `db_config.php` configurado con IP correcta de MariaDB
- [ ] Archivo `salud.php` accesible y retorna "OK"
- [ ] HAProxy instalado y configurado
- [ ] IPs de backend configuradas correctamente en `haproxy.cfg`
- [ ] Acceso a estadísticas de HAProxy funcionando
- [ ] Balanceo de carga funcionando (cambia entre WEB01 y WEB02)
- [ ] Alta disponibilidad probada (detener un servidor)
- [ ] Sesiones persisten entre servidores

---

## 🎓 Para la Demostración en Clase

1. **Mostrar arquitectura**: Explica los 3-4 servidores y sus roles
2. **Acceder a la aplicación**: Navega por el sistema
3. **Mostrar balanceo**: Recargar y ver cómo cambia el nodo en el footer
4. **Mostrar estadísticas**: Accede a `http://<IP_HAPROXY>:8404/stats`
5. **Simular caída**: Detén Apache en un nodo y muestra que sigue funcionando
6. **Restaurar servicio**: Vuelve a encender Apache y muestra recuperación automática
7. **Mostrar persistencia**: Realiza operaciones que requieran sesión

---

## 📚 Recursos Adicionales

- [Documentación oficial de HAProxy](http://www.haproxy.org/#docs)
- [Documentación de Apache](https://httpd.apache.org/docs/)
- [Documentación de MariaDB](https://mariadb.com/kb/en/documentation/)

---

**¡Éxito con tu presentación! 🚀**
