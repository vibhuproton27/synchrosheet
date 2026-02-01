# SynchroSheet

**Bi-directional synchronization between WooCommerce and Google Sheets**

## 🚀 Features

- 🔄 **Two-way sync**: WooCommerce ↔ Google Sheets
- 🔐 **OAuth 2.0 authentication**: Secure Google Sheets access
- ⚡ **Real-time updates**: Automatic sync on order changes
- 🛡️ **WordPress Security**: Nonces, sanitization, capability checks
- 📊 **Professional Admin UI**: Clean settings interface

## 🛠️ Tech Stack

- WordPress 6.7+
- WooCommerce 9.4+
- PHP 8.1+
- Google API PHP Client v2.19
- Docker (wp-env) for development

## 📋 Development Status

🚧 **In Active Development**

### Currently implemented:
- ✅ Admin settings page
- ✅ Settings persistence with WordPress Settings API
- ✅ Security measures (nonces, sanitization, capability checks)

### In Progress:
- 🔨 OAuth 2.0 flow
- 🔨 WooCommerce → Sheets sync
- 🔨 Sheets → WooCommerce sync

## 💻 Local Development

```bash
# Clone repository
git clone git@github.com:vibhuproton27/synchrosheet.git
cd synchrosheet

# Install dependencies
composer install

# Start WordPress environment
wp-env start

# Access site
# WordPress: http://localhost:8888/wp-admin
# Username: admin
# Password: password
📝 License
GPL v2 or later

👨‍💻 Author
Built with ❤️ and Cursor AI

⭐ Star this repo if you find it useful!
