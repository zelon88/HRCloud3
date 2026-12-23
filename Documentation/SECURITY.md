# 🔐 HRCloud3 Security Policy

HRCloud3 keeps people's files behind their accounts, which means it is built to be attacked. If you have found a way in, we want to hear about it.

> [!IMPORTANT]
> **Never report a vulnerability in a public issue, pull request or discussion.** A public report puts every installation at risk before a fix exists. Use the private channel below.

---

## ✅ Supported Versions

Security fixes are made for these two, and nothing else.

| Version | What it is | Supported |
| :--- | :--- | :---: |
| **The latest tagged release** | The newest `vX.Y.Z` tag. | ✅ |
| **Bleeding Edge** | The `master` branch, as it stands. | ✅ |
| **Any older tagged release** | Fixes are never backported. Update to the latest tagged release to receive them. | ❌ |

**To install a fix,** unpack the release over your installation's `Application` folder, then run `--config --repair` and `-fp`, as *Upgrading* in the [README](../README.md) says. `php cloudCore.php -u` installs no release of HRCloud3 yet. It stops with error 29006 and changes nothing, because a release of HRCloud3 holds no `config.php`.

---

## 📬 Reporting A Vulnerability

1. Open the **Security** tab of [zelon88/HRCloud3](https://github.com/zelon88/HRCloud3).
2. Choose **Report a vulnerability**.
3. Describe it in the private advisory that opens. Only the maintainer and you can read it.

**Every report is accepted and read**, whatever its severity, and whether or not it carries a proof of concept.

Every part of this repository is covered: the core, the interfaces, the Engine, the pipelines, the bundled ScanCore, the tools in `Documentation/Build` and the documentation. A vulnerability in a third party dependency is covered too when HRCloud3 is how it is reached. Please report it upstream as well.

### 📝 A useful report says

| | |
| :--- | :--- |
| **Version** | A tag, or a commit on `master`. |
| **Installation** | The output of `php cloudCore.php -v`, where there is one. |
| **Configuration** | The settings involved, by their labels in `config.php`. |
| **Reproduction** | The steps, and a proof of concept if you have one. |
| **Impact** | What an attacker gains. |

---

## 🔄 How A Report Is Handled

1. The report is acknowledged in its private advisory.
2. It is reproduced against every supported version.
3. A fix is made on Bleeding Edge, and ships in the next tagged release. A fix to the bundled Engine is made in the Engine first.
4. The advisory is published once the fix has shipped. `CHANGELOG.txt` records the fix with the advisory's GHSA number.

Nothing about a vulnerability is made public before it is patched.

---

## 🏆 Credit

**Every reporter is credited publicly once the vulnerability is patched**, in the published advisory and in the changelog, under the name or handle you choose. If you would rather not be named, say so and you will not be.

---

## 🧱 The Security Model

> [!NOTE]
> **The sandbox is the security boundary.** Every dependency that parses an uploaded file is assumed to be exploitable, so it runs inside bubblewrap with no network. Sanitizers, filters and lint checks are convenience layers and are never relied on as a boundary.

HRCloud3 sets no cookie, keeps no database and makes no third party connection unless you ask for one. A signed in page holds a short lived key in its memory, never in a cookie. Serve accounts over HTTPS, as [ABOUT_AUTHENTICATION.txt](ABOUT_AUTHENTICATION.txt) says.

A way past a convenience layer is still a vulnerability, and is still credited, even when the sandbox contains it.

| Read more | About |
| :--- | :--- |
| [ABOUT_AUTHENTICATION.txt](ABOUT_AUTHENTICATION.txt) | How accounts, sign ins and keys work. |
| [ABOUT_ENCRYPTION.txt](ABOUT_ENCRYPTION.txt) | How a user's files are encrypted. |
| [ABOUT_STORAGE.txt](ABOUT_STORAGE.txt) | How a user's files and libraries are kept. |
| [ABOUT_NETWORK_ISOLATION.txt](ABOUT_NETWORK_ISOLATION.txt) | How a pipeline is kept off the network. |
| [ABOUT_DATA_DIRECTORY_PROTECTION.txt](ABOUT_DATA_DIRECTORY_PROTECTION.txt) | How stored files are kept from being browsed. |
| [ABOUT_MANAGED_LOCATIONS.txt](ABOUT_MANAGED_LOCATIONS.txt) | How root is kept from trusting anything the web server account can change. |
| [ABOUT_DEPENDENCIES.txt](ABOUT_DEPENDENCIES.txt) | How every dependency is audited before it is adopted. |

The plain text source of truth for this policy is [SECURITY.txt](SECURITY.txt).
