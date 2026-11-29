# HRCloud3

A home-hosted cloud storage platform, built on the [HRProprietary Engine](https://github.com/zelon88/HRProprietary).

HRCloud3 is the successor to [HRCloud2](https://github.com/zelon88/HRCloud2). It is being rebuilt from scratch. It installs, keeps accounts, answers the Engine's commands & serves its pages: signing in, an empty App Launcher, Files & settings.

No cookies. No databases. No third party connections. No analytics.

## Where The Rebuild Stands

v1.0.3 is HRCloud3 on the HRProprietary Engine v5.0.1, keeping files, & keeping a library's files encrypted where you ask it to, with the installation's key or with each user's own. It changes the Engine, which `Documentation/ENGINE_RECONCILIATION_HRCLOUD3.txt` records.

What v1.0.3 added:
- Encryption at rest at the user level, for a personal library. Set its `Encryption` to `user` & every file it is given is sealed with its user's own key, which only their sign in holds, so a copy of the data location & the installation together opens none of it.
- Each user is given their key as they sign in, wrapped under their password. Changing the password wraps it again.
- A recovery key a user may make in Settings. A password reset locks their key, & their recovery key unlocks it. Files their locked key seals show as locked, & can still be deleted.
- Files a library held before it was put at the user level are sealed with each user's key while that user has the library open, a little at a time.
- PHP 8.1 is the oldest PHP HRCloud3 runs on.

What v1.0.2 added:
- Encryption at rest, per library, at the install level, kept by a new Engine core, the Encryption Core. Set a library's `Encryption` to `install` & every file it is given is encrypted before it reaches the disk, & decrypted as it is downloaded.
- A data key of its own beside the install secret, which `-fp` makes & never replaces. Back it up with the libraries.
- `--storage --encrypt`, which encrypts what a library already holds. It locks nothing, so pages keep working, & a run that is stopped, or loses its power, loses nothing: the next run or a sweep puts back whatever it had set aside.

What v1.0.1 added:
- The HRProprietary Engine v5.0.1, exactly as it is released, with ScanCore v2.0.0 in the ScanCore pipeline's folder.

What v1.0.0 added:
- Libraries, kept by a new Engine core, the Storage Core. A personal library gives every user a space of their own. A shared library is read by every signed in user & written by admins, everyone or nobody, as you set. It records who added what, so an admin or whoever added something can delete it forever.
- A Files page: folders, upload (or drop), download, rename, move, copy & delete.
- A trash. Put things back, delete them forever, or let the trash empty itself after 30 days.
- Names are kept exactly as typed, a link is never followed, & nothing is ever written over.
- The quota & the storage reserve hold for every library, with or without the listener.

What v0.9.9 added:
- A modular interface in `UI/Default`, built by a new Engine core, the Page Core, from separate components, language packs, colors & scripts. An interface of your own carries only the files it changes.
- Signing in, the App Launcher (empty for now) & a settings page.
- Changing your own password or email address while signed in.
- With verbose logging on, every page logs exactly which files, at which versions, it was built from.

What the Engine already gives it:
- Accounts with no cookies & no database, email confirmation, account recovery & limits on attempts.
- A folder of their own for every signed in user, outside the web root.
- An installer, a repair command, self updating, a dependency manifest, sandboxing & logging.

What is planned, roughly in this order:
- Choosing, for each library, whether it is encrypted with each user's own key.
- Compression with a dictionary of each user's own.
- The rest of the web interface: administration.
- An App Launcher for sandboxed apps, & first party apps such as Notes & HRAI.
- Sharing, friends & teams.

The prototype that held this repository until v0.9.7 is retired. Its notes are kept in `Documentation/CHANGELOG.txt`.

## Installing

HRCloud3 runs on Linux with Apache & PHP, & installs as every application on the HRProprietary Engine does. Unpack a release into `/var/www/html/HRProprietary/HRCloud3`, then from there:

```
sudo php cloudCore.php --config --repair
sudo php cloudCore.php --setup
sudo php cloudCore.php -fp
sudo php cloudCore.php -v
```

`-h` lists every command. Accounts are added from the command line, & every visitor signs in by default:

```
sudo php cloudCore.php --account --add <USERNAME> <ADDRESS>
sudo php cloudCore.php --account --list
```

Libraries are listed in `Resources/config.php` under `--Libraries--`. By default there is a personal library, Drive, & a shared one, Shared, both kept in the data location. `-v` names each library & whether it can be used.

To keep a library encrypted, set its `Encryption` to `install`, & encrypt what it already holds:

```
sudo php cloudCore.php --storage --encrypt
```

`-fp` makes the data key in `/DATA/HRCloud3/Secrets`. Nothing an encrypted library holds can be read without it, so back it up with the libraries & keep the copy apart from them. A library kept in the data location shares a disk with the key, & `-v` says so. `Documentation/ABOUT_ENCRYPTION.txt` says what encryption at the install level protects, & what it does not.

To keep a personal library encrypted with each user's own key, set its `Encryption` to `user`. Each user is given a key the next time they sign in, & their page seals what the library already held with it while they have the library open. `--storage --encrypt` encrypts with the data key whatever a user has not opened yet. A user who forgets their password loses what their key sealed unless they made a recovery key, so tell your users to make one in Settings. Back up `/DATA/HRCloud3/Accounts` with the libraries, because each user's key is kept there, wrapped.

To upgrade an installation, unpack the new release into its application folder, `/DATA/HRCloud3/Application`. A release holds no `config.php`, so yours is kept. Then:

```
sudo php /DATA/HRCloud3/Application/cloudCore.php --config --repair
sudo php /DATA/HRCloud3/Application/cloudCore.php -fp
```

`--config --repair` adds any setting the release needs & keeps every value you set, & `-fp` takes away anything no release ships any more, such as `Resources/ScanCore` from v1.0.1. A release unpacked where you unpacked the first one installs a new `config.php` of defaults, & is refused where it drops code, as v1.0.1 drops `Resources/ScanCore`. `Documentation/ABOUT_MANAGED_LOCATIONS.txt` describes every way to upgrade.

## Documentation

- `Documentation/CHANGELOG.txt` lists every change, newest first.
- `Documentation/ABOUT_AUTHENTICATION.txt` describes accounts.
- `Documentation/CREATING_INTERFACES.txt` describes HRCloud3's interfaces & how to make one.
- `Documentation/ABOUT_PAGES.txt` describes how the Engine's Page Core builds a page.
- `Documentation/ABOUT_STORAGE.txt` describes libraries, the Files page & the trash.
- `Documentation/ABOUT_ENCRYPTION.txt` describes encrypted libraries, the data key, each user's own key, recovery keys & what they protect.
- `Documentation/ABOUT_ENGINE_CONTRACT.txt` describes what HRCloud3 supplies to the Engine.
- `Documentation/ENGINE_RECONCILIATION_HRCLOUD3.txt` records every change HRCloud3 makes to its copy of the Engine.
- `Documentation/ERROR_DESCRIPTIONS.txt` describes every warning & numbered error.

## License

GNU GPLv3. See `LICENSE`.

<3 Open-Source

[HRCloud3](https://github.com/zelon88/HRCloud3) by [HonestRepair](https://www.HonestRepair.net)
