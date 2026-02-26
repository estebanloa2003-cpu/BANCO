# 📁 Carpeta de Configuración - Banco de Sangre

Esta carpeta contiene todos los archivos de configuración necesarios para montar la arquitectura de Alta Disponibilidad del Sistema de Banco de Sangre.

---

## 📄 Archivos Incluidos

### 1. **PASO_A_PASO.md** 📖
**Descripción:** Guía completa de instalación paso a paso para todo el sistema.

**Uso:** Lee este archivo primero para entender el proceso completo de configuración.

---

### 2. **haproxy.cfg** ⚖️
**Descripción:** Archivo de configuración para HAProxy (Balanceador de Carga).

**Ubicación destino:** `/etc/haproxy/haproxy.cfg`

**Servidor:** Balanceador (ej. 192.168.1.100)

**Instalación:**
```bash
sudo cp haproxy.cfg /etc/haproxy/haproxy.cfg
sudo systemctl restart haproxy
```

**⚠️ IMPORTANTE:** Edita las IPs de los servidores backend antes de copiar el archivo.

---

### 3. **50-server.cnf** 🗄️
**Descripción:** Archivo de configuración para MariaDB (Base de Datos).

**Ubicación destino:** `/etc/mysql/mariadb.conf.d/50-server.cnf`

**Servidor:** Base de Datos (ej. 192.168.1.103)

**Instalación:**
```bash
sudo cp 50-server.cnf /etc/mysql/mariadb.conf.d/50-server.cnf
sudo systemctl restart mariadb
```

**Propósito:** Configura MariaDB para aceptar conexiones remotas desde los nodos Apache.

---

### 4. **apache-virtualhost.conf** 🌐
**Descripción:** Archivo de VirtualHost para Apache.

**Ubicación destino:** `/etc/apache2/sites-available/banco-sangre.conf`

**Servidor:** Nodos Web (WEB01 y WEB02)

**Instalación:**
```bash
sudo cp apache-virtualhost.conf /etc/apache2/sites-available/banco-sangre.conf
sudo a2ensite banco-sangre.conf
sudo systemctl reload apache2
```

**Propósito:** Configura el VirtualHost de Apache para el sitio del banco de sangre.

---

### 5. **apache-vhost.conf** 🌐
**Descripción:** Configuración alternativa de VirtualHost para Apache (simplificada).

**Uso:** Similar a `apache-virtualhost.conf`, usa el que prefieras.

---

### 6. **mariadb-config.cnf** 🗄️
**Descripción:** Archivo de configuración completa para MariaDB con más opciones.

**Uso:** Alternativa más completa a `50-server.cnf`. Úsala si necesitas configuración más avanzada.

---

### 7. **setup-scripts.sh** 🚀
**Descripción:** Script automatizado de instalación para todos los componentes.

**Uso:**
```bash
chmod +x setup-scripts.sh
./setup-scripts.sh
```

**Opciones disponibles:**
1. Instalar HAProxy
2. Instalar Apache + PHP
3. Instalar MariaDB
4. Verificar servicios

**Propósito:** Automatiza la instalación de cada componente.

---

## 🗂️ Estructura de Archivos

```
config/
├── README.md                    # Este archivo
├── PASO_A_PASO.md              # Guía completa de instalación
├── haproxy.cfg                  # Configuración HAProxy
├── 50-server.cnf               # Configuración MariaDB
├── mariadb-config.cnf          # Configuración MariaDB (alternativa)
├── apache-virtualhost.conf     # VirtualHost Apache
├── apache-vhost.conf           # VirtualHost Apache (alternativa)
└── setup-scripts.sh            # Scripts de instalación automatizada
```

---

## 🚀 Inicio Rápido

### Método 1: Manual (Recomendado para Aprendizaje)

1. **Lee primero:** [PASO_A_PASO.md](PASO_A_PASO.md)
2. **Sigue cada paso** de la guía para cada servidor
3. **Copia los archivos** de configuración según corresponda
4. **Verifica** que todo funcione correctamente

### Método 2: Semi-Automatizado

1. **Copia toda la carpeta config** a cada servidor:
   ```bash
   scp -r config/ usuario@192.168.1.100:/tmp/
   ```

2. **Ejecuta el script** según el tipo de servidor:
   ```bash
   cd /tmp/config
   chmod +x setup-scripts.sh
   ./setup-scripts.sh
   ```

3. **Selecciona la opción** correspondiente al tipo de servidor

---

## 📋 Checklist de Configuración

### Servidor HAProxy (Balanceador)
- [ ] Archivo: `haproxy.cfg` copiado y editado
- [ ] IPs de backend configuradas correctamente
- [ ] Puerto 80 abierto en firewall
- [ ] Estadísticas accesibles en puerto 8404

### Servidores Apache (WEB01 y WEB02)
- [ ] Archivo: `apache-virtualhost.conf` copiado
- [ ] Archivos PHP copiados a `/var/www/html/`
- [ ] `db_config.php` editado con IP de MariaDB
- [ ] Módulos rewrite y headers habilitados
- [ ] Archivo `salud.php` accesible

### Servidor MariaDB (Base de Datos)
- [ ] Archivo: `50-server.cnf` copiado
- [ ] `bind-address` configurado a `0.0.0.0`
- [ ] Base de datos `banco_sangre` creada
- [ ] Usuario `admin_banco` creado
- [ ] Archivo `BANCO.SQL` importado
- [ ] Puerto 3306 abierto para nodos Apache

---

## 🔍 Verificación Rápida

### Probar HAProxy
```bash
curl http://192.168.1.100
```

### Probar Apache
```bash
curl http://192.168.1.101/salud.php
curl http://192.168.1.102/salud.php
```

### Probar MariaDB
```bash
mysql -h 192.168.1.103 -u admin_banco -p banco_sangre
```

---

## 🆘 Soporte

Si tienes problemas:

1. **Revisa los logs:**
   - HAProxy: `sudo tail -f /var/log/haproxy.log`
   - Apache: `sudo tail -f /var/log/apache2/error.log`
   - MariaDB: `sudo tail -f /var/log/mysql/error.log`

2. **Verifica servicios:**
   ```bash
   sudo systemctl status haproxy
   sudo systemctl status apache2
   sudo systemctl status mariadb
   ```

3. **Consulta la sección "Solución de Problemas"** en [PASO_A_PASO.md](PASO_A_PASO.md)

---

## 📝 Notas Importantes

- **IPs de ejemplo:** Todas las IPs en los archivos son ejemplos (192.168.1.x). Debes cambiarlas por tus IPs reales.
- **Contraseñas:** Las contraseñas de ejemplo deben cambiarse por contraseñas seguras.
- **Firewall:** Asegúrate de configurar el firewall en cada servidor para permitir el tráfico necesario.
- **Testing:** Siempre prueba en un ambiente de desarrollo antes de implementar en producción.

---

**¡Todo listo para configurar tu sistema de alta disponibilidad! 🎉**
