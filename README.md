# Redirect After Login - Moodle Plugin

This Moodle plugin allows administrators to define custom redirection behavior after user login. It supports both **global redirects** and **cohort-based redirects**, giving you fine-grained control over post-login navigation.

---

## 🆕 Features

### ✅ Global Redirection (since v1.0.0 – 2024-05-01)
- Redirect all users to a specific URL after login (e.g. `/my/`, a course, or a dashboard).
- Option to exclude **administrators** and/or **managers** from global redirection.

### ✅ Cohort-based Redirection (since v1.1.0 – 2024-05-09)
- Assign specific redirect URLs to individual cohorts.
- Cohorts already mapped are hidden from the dropdown to avoid duplicates.
- Add multiple cohort mappings in a single form.
- Display of existing mappings in a table with delete icons.
- Option to exclude **admins** and/or **managers** from **cohort-based redirects**.

### ✅ Bug Fixes (v1.1.1 – 2024-05-28)
- Fixed Moodle error during signup caused by `$SESSION->wantsurl` being stored as an object (now stored as a string using `->out(false)`).

---

## 🛠️ Installation

1. Copy the plugin into:  
   `local/redirectafterlogin`

2. Go to **Site administration > Notifications** to trigger the installation.

---

## ⚙️ Configuration

Access the plugin settings at:  
**Site administration > Plugins > Local plugins > Redirect After Login**

You can configure:

- ✅ Enable/disable the plugin.
- ✅ Set the default global redirect URL.
- ✅ Choose whether to apply redirection to admins and/or managers.
- ✅ Define cohort-specific redirects via the **"Cohort redirect mappings"** subpage.

---

## 🔁 Redirection Logic

1. If the user belongs to a cohort with a defined redirect → they are redirected to that URL (first match wins).
2. If no cohort match → global redirect applies.
3. If neither is defined → Moodle default behavior is used.
4. Exclusion rules for admins and managers are respected.

---

## 🌐 Language Support

- English (en)
- French (fr)

---

## 🧪 Compatibility

- Tested with **Moodle 4.5+**
- Works with both `/login/index.php` and `/login/signup.php`
- Safely stores all redirect URLs as **strings** to avoid session errors

---

## 📄 License

This plugin is licensed under the **GNU GPL v3**.  

---

## 🙋 Maintainer

Developed by [Samar - Elearning Touch]  
Contact: [Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com>]
