<p align="center">
  <img src="Documentation/Logos/HRCloud3_banner.png" alt="HRCloud3" width="520">
</p>

<h3 align="center">A cloud of your own, on a server of your own.<br>Encrypted with your own key, where you want it.</h3>

<p align="center">
  A home-hosted cloud storage platform for Linux, built on the <a href="https://github.com/zelon88/HRProprietary">HRProprietary Engine</a>.<br>
  The successor to <a href="https://github.com/zelon88/HRCloud2">HRCloud2</a>, rebuilt from scratch.
</p>

<p align="center">
  No cookies &nbsp;&middot;&nbsp; No databases &nbsp;&middot;&nbsp; No analytics &nbsp;&middot;&nbsp; No third party connections unless you ask for one
</p>

<p align="center">
  <a href="#-installing"><strong>Install</strong></a> &middot;
  <a href="#-where-the-rebuild-stands">What's New</a> &middot;
  <a href="Documentation/ABOUT_ENCRYPTION.txt">Encryption</a> &middot;
  <a href="#-documentation">Documentation</a>
</p>

---

HRCloud3 installs, keeps accounts, answers the Engine's commands & serves its pages: signing in, Home with HRAI, an App Launcher with Notes, Images & Music, Files, settings & an Admin page for administrators.

## 🧭 Where The Rebuild Stands

v1.1.6 is HRCloud3 on the HRProprietary Engine v5.1.5, keeping files, & keeping a library's files & their names encrypted where you ask it to, with the installation's key or with each user's own, & compressing them too where you ask, & letting each user raise how their own files are kept, with an Admin page for its administrators, & apps, each in a sandbox of its own, Notes, Images & Music, which open the files you choose. It changes the Engine, which `Documentation/ENGINE_RECONCILIATION_HRCLOUD3.txt` records.

What v1.1.6 added:
- Open a file with an app. A picture's or a song's name in Files opens it with Images or Music, & Open with names any other app that opens it. A bar above the app names the file & goes back to its folder. The file is chosen by a form, so its name is never in an address.
- Images shows a picture, fitted or at its own size, zoomed, moved & turned, & says how large it is. Music plays a song or a sound, with a slider, skipping, volume & repeat.
- Notes never writes over a note that was changed somewhere else since it read it. It asks whether to keep yours, or to show theirs & keep yours as a new note, so nothing is lost.
- Every write over a file holds it while it is put in place, so two at once never both win, wherever your library is kept. On a network share that holds between everything one server writes, & not between two servers that share a library.
- A file on an SMB share is no longer lost where it is written over while something else has it open. A write over leaves the old file or the new one, whatever your library is kept on.
- Reloading a page, or leaving it by an address, no longer signs you out where your page was about to trade its key.
- HRAI finds a name that begins or ends with a digit again, such as `2018 taxes.txt`.
- Upgrading needs no new setting. Run `--config --repair` & `-fp` as always.

What v1.1.5 added:
- An upload stays signed in however long it takes. Your page takes a pass for each upload, which signs it in once it arrives, & keeps your keys, so a long upload to a library kept with your own key is still sealed with it. An app's save takes one too.
- A trade of your page's key whose answer is lost, to the network or to a page you left during it, no longer signs you out. Your page asks again, & is answered with the same key.
- The HRProprietary Engine v5.1.5, which hardens the limit on attempts.
- Upgrading needs `--config --repair`, which adds `--Sign In Upload Pass Window--`, as below.

What v1.1.4 added:
- Apps. Each app is a tile on the Apps page, & opens in a sandboxed frame of a page of its own. An app runs in your browser alone, can reach nothing itself, & keeps what it keeps in a folder of yours, `Apps` & then its name, in your own library, where your quota, encryption & the trash hold for it as for anything of yours.
- Notes, the first app. Each note is a text file in `Apps/Notes`, kept as you write it.
- The HRProprietary Engine v5.1.4, whose dependency approvals run to 01/01/2028, the Engine's own Bubblewrap & Tar among them. Two in the Model pipeline's record, MeshLab & PyMeshLab, still end on 01/01/2027, & HRCloud3 runs no pipeline.
- `-u=edge` asks for the repository's default branch, whatever it is named. `-u` installs no release of HRCloud3 yet, as *Upgrading* says.

What v1.1.3 added:
- Settings save as you change them. Each says Saved beside it, & goes back where it could not be saved. Only what asks for your password, builds something, or lasts keeps a button.
- Your interface, language & color are kept in your account, & every page you sign in to, on any tab or device, is drawn with them. A color shows at once, & an interface or a language on your next page, or at once with Show it now.
- Changing how a library keeps your files asks first, & says what the change does.
- The tools that test HRCloud3 in a browser, validate its pages, plant faults & test an upgrade are in `Documentation/Build`, so anybody can run them.

What v1.1.2 added:
- The Admin page, last in the taskbar of an administrator & of nobody else. It shows what your server runs, how its accounts are kept, every account & every library, & the newest warnings in its log. It confirms, disables or enables an account, or signs it out everywhere, each time asking for your password again. Adding & removing an account, making one an administrator's & giving one a new password stay at the command line, & so does every change to an administrator's account, your own included, so no page can lock an administrator out.
- Disabling an account, on the page or with `--account --disable`, ends every sign in it had for good, & enabling it again revives none.
- The encrypted format has a name: HRPCrypt.
- Every page is kept out of a frame of another site while accounts are on. Until then a site that framed a signed in page could read its key, or sign you in as somebody else. This is [GHSA-m3wr-pvgw-v8p9](https://github.com/zelon88/HRProprietary/security/advisories/GHSA-m3wr-pvgw-v8p9), published once the fix had shipped.

What v1.1.1 added:
- The HRProprietary Engine v5.1.0, which carries every change HRCloud3 made to the Engine through v1.1.0.
- Compression, for a library that keeps its files encrypted. Set its `Compression` to `on`, or to `offered` to let each user turn it on for their own space in Settings. What is added from then on is compressed as it is encrypted, a 64 KiB part at a time, so downloading part of a file still reads only that part. Photos, films, songs & archives are never tried, because they are compressed already, & what a library already holds is kept as it is.

What v1.1.0 added:
- Sealed names. A library at `install` or `user` seals the name of every file & folder it keeps, as it encrypts each file, so its disk shows no name a user gave. Pages show each name as it was given, & every action is still one rename. A name may be at most 127 bytes there.
- HRAI, an assistant on Home that reads what you ask in English, by rules, on your own server. It opens a page or a library, finds files by name, says how much space you keep, & makes a folder. It sends nothing anywhere, & nothing you ask it is logged.
- Apps, the App Launcher, has a tab of its own between Home & Files.
- Rules for organizing files, in Settings. Choose files in Files to organize, move or delete them together, & turn on Organize as I upload to put each upload away as it arrives.
- A terms of service & a privacy policy, offered on every page where you name them, & agreed to before registering & signing in where you require it, & again when either changes.
- A new look, with more contrast & a woven texture of its own.

What v1.0.5 added:
- A plain file another program puts in an encrypted space, as a backup restored over it would, is found as its user lists the folder it is in, & their page encrypts the space again. The log says so. A file the walk passes over, as one with a second name, a damaged one or one on another disk, never starts it again.
- The Settings forms that ask for a password name the account to browsers & password managers, in a hidden field that is never sent.

What v1.0.4 added:
- A choice for each user. Give a personal library an `EncryptionUpTo`, & each user may raise their own space in it from the library's `Encryption` up to that level, in Settings. What the space already holds is encrypted to the new level the next time they open it. A level lowered changes only what is added after, & nothing is ever kept less encrypted than it was.
- `--Recovery Keys--`, which says whether users may make a recovery key. `offered` is the default. `required` keeps nothing encrypted with a user's own key until they have made one, & says so on their pages. `forbidden` makes none, & lets go of every recovery key as its user next signs in, so a password reset loses what that user's key encrypts.
- `-fp` exits with a status of 1 where it leaves the install secret, or a data key the installation needs, unsettled.

What v1.0.3 added:
- Encryption at rest at the user level, for a personal library. Set its `Encryption` to `user` & every file it is given is sealed with its user's own key, which only their sign in holds, so somebody with a copy of the data location & the installation together can't read yours without your password or your recovery key.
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

The prototype that held this repository until v0.9.7 is retired. Its notes are kept in `Documentation/CHANGELOG.txt`.

## ⚙️ What the Engine Already Gives It

- Accounts with no cookies & no database, email confirmation, account recovery & limits on attempts.
- A folder of their own for every signed in user, outside the web root.
- An installer, a repair command, a dependency manifest, sandboxing & logging.

## 🗺️ What Is Planned

Roughly in this order:
- Compressing what a library already holds.
- More apps for the App Launcher, sandboxed & first party, & installing one an administrator enables.
- A Home of your own, with shortcuts & workflows pinned to it, & an HRAI that does more.
- Sharing, friends & teams.

## 📦 Installing

HRCloud3 runs on Debian or Ubuntu Linux with Apache & PHP, & installs as every application on the HRProprietary Engine does. Unpack a release into `/var/www/html/HRProprietary/HRCloud3`, then from there:

```
sudo php cloudCore.php --config --repair
sudo php cloudCore.php --setup
sudo php cloudCore.php -fp
sudo php cloudCore.php -v
```

A release unpacked from GitHub holds the repository's own `.github` folder. `-fp` leaves it where it is, & `-v` reports the hosted location as KEPT & asks you to move it out of the web root, as it does a `.git` folder. The Apache configuration refuses both meanwhile.

`-h` lists every command. Accounts are added from the command line, & every visitor signs in by default:

```
sudo php cloudCore.php --account --add <USERNAME> <ADDRESS>
sudo php cloudCore.php --account --list
```

Libraries are listed in `Resources/config.php` under `--Libraries--`. By default there is a personal library, Drive, & a shared one, Shared, both kept in the data location. `-v` names each library & whether it can be used.

Visitors may not register by default. Set `--Allow Registration--` to `TRUE` to let them.

### 🛡️ The Admin Page

Make an account an administrator's, & it finds Admin last in its taskbar:

```
sudo php cloudCore.php --account --admin <USERNAME>
```

The page shows what your server runs, every account & library, & the newest warnings & errors your server logged today & yesterday, & lets you confirm, disable or enable an account, or sign it out everywhere. Each change asks for your password again, & is a warning in the log naming you, the account & the change. Everything else about accounts stays at `--account`, which root runs, & the page lists those commands. `Documentation/ABOUT_AUTHENTICATION.txt` says what the page may see & change, under --An Administrator's Page--.

### 🔐 Keeping a Library Encrypted

To keep a library encrypted, set its `Encryption` to `install`, & encrypt what it already holds:

```
sudo php cloudCore.php --storage --encrypt
```

`-fp` makes the data key in `/DATA/HRCloud3/Secrets`. Nothing an encrypted library holds can be read without it, so back it up with the libraries & keep the copy apart from them. A library kept in the data location shares a disk with the key, & `-v` says so. `Documentation/ABOUT_ENCRYPTION.txt` says what encryption at the install level protects, & what it does not.

To keep a personal library encrypted with each user's own key, set its `Encryption` to `user`. Each user is given a key the next time they sign in, & their page seals what the library already held with it while they have the library open. `--storage --encrypt` encrypts with the data key whatever a user has not opened yet. A user who forgets their password loses what their key sealed unless they made a recovery key, so tell your users to make one in Settings, or set `--Recovery Keys--` to `required`. Back up `/DATA/HRCloud3/Accounts` with the libraries, because each user's key is kept there, wrapped.

To let each user choose, give a personal library an `EncryptionUpTo` above its `Encryption`. This keeps Drive unencrypted unless a user raises it:

```
'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none', 'EncryptionUpTo' => 'user'),
```

An encrypted library seals every name too. Each folder keeps the IV its names are sealed under in a file named ` .hrcloud3-iv`, which begins with a space, so back up every file in a folder, & nothing its names need is left behind.

### 🗜️ Compressing a Library

A library that keeps its files encrypted can compress them as well, as each is encrypted. Give it a `Compression` of `on`, or `offered` for a personal library, which lets each user turn it on for their own space in Settings:

```
'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'offered'),
```

What is written from then on is compressed, & what the library holds already is kept as it is. Compressing costs time as each file is uploaded, a lot on a small computer like a Raspberry Pi, & reading a file back costs little. It uses PHP's own zlib, which every common PHP carries. Each 64 KiB part of a file is compressed on its own, with nothing of any other file, so the disk shows how far each part shrank, though never what it holds. A library that is not encrypted is best compressed by its disk, as btrfs & ZFS can. `Documentation/ABOUT_ENCRYPTION.txt` says more under --Compression--.

### 📄 Terms of Service & Privacy Policy

Write each as a plain text file, & keep it beside `config.php` in the installation, `/DATA/HRCloud3/Application/Resources`, which nothing can fetch, so only HRCloud3 shows it. Then name both in that `config.php`:

```
$TermsOfServiceFile = '/DATA/HRCloud3/Application/Resources/terms.txt';
$PrivacyPolicyFile = '/DATA/HRCloud3/Application/Resources/privacy.txt';
$RequireAgreement = TRUE;
```

Every page then offers both, below what it holds. With `$RequireAgreement` set, a visitor agrees to them to register, & every user agrees before they next sign in, & again once either changes, unless `$RequireAgreementAgain` is `FALSE`. `-v` says whether the web server account can read each.

### ⬆️ Upgrading

To upgrade an installation, unpack the new release into its application folder, `/DATA/HRCloud3/Application`. A release holds no `config.php`, so yours is kept. Then:

```
sudo php /DATA/HRCloud3/Application/cloudCore.php --config --repair
sudo php /DATA/HRCloud3/Application/cloudCore.php -fp
```

`--config --repair` adds any setting the release needs & keeps every value you set, as it adds `--Recovery Keys--` for v1.0.4, the terms of service & privacy policy for v1.1.0, `--Require Current Dependency Approvals--` for v1.1.1, & `--Sign In Upload Pass Window--` for v1.1.5, each of which needs it, though v1.1.6 adds none, & `-fp` takes away anything no release ships any more, such as `Resources/ScanCore` from v1.0.1. A release unpacked where you unpacked the first one installs a new `config.php` of defaults. `Documentation/ABOUT_MANAGED_LOCATIONS.txt` describes every way to upgrade.

`-u`, the Engine's updater, installs no release of HRCloud3 yet. It merges your `config.php` with the one a release brings, & a release of HRCloud3 brings none, so it stops with error 29006 & changes nothing. Upgrade as above.

## 📚 Documentation

| Document | What it covers |
| --- | --- |
| [`CHANGELOG.txt`](Documentation/CHANGELOG.txt) | Every change, newest first. |
| [`ABOUT_AUTHENTICATION.txt`](Documentation/ABOUT_AUTHENTICATION.txt) | Accounts, each user's own key, recovery keys, & the terms of service & privacy policy. |
| [`ABOUT_STORAGE.txt`](Documentation/ABOUT_STORAGE.txt) | Libraries, the Files page, the trash, search & the rules that organize files. |
| [`ABOUT_ENCRYPTION.txt`](Documentation/ABOUT_ENCRYPTION.txt) | Encrypted libraries & sealed names, the data key, each user's own key & choice, recovery keys & what they protect. |
| [`ABOUT_APPS.txt`](Documentation/ABOUT_APPS.txt) | Apps, the sandbox each runs in, what one may ask for, opening a file with one, Notes, Images & Music, & how to write one. |
| [`CREATING_INTERFACES.txt`](Documentation/CREATING_INTERFACES.txt) | HRCloud3's interfaces & how to make one. |
| [`ABOUT_PAGES.txt`](Documentation/ABOUT_PAGES.txt) | How the Engine's Page Core builds a page. |
| [`ABOUT_ENGINE_CONTRACT.txt`](Documentation/ABOUT_ENGINE_CONTRACT.txt) | What HRCloud3 supplies to the Engine. |
| [`ENGINE_RECONCILIATION_HRCLOUD3.txt`](Documentation/ENGINE_RECONCILIATION_HRCLOUD3.txt) | Every change HRCloud3 makes to its copy of the Engine. |
| [`ERROR_DESCRIPTIONS.txt`](Documentation/ERROR_DESCRIPTIONS.txt) | Every warning & numbered error, its cause & its fix. |

## 🏗️ Built on HRProprietary

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/zelon88/HRProprietary"><img src="Documentation/Logos/HRProprietary_banner.png" alt="HRProprietary" height="64"></a><br>
      <sub>The engine HRCloud3 runs on. Its installer, sandbox, accounts, libraries & encryption are the Engine's.</sub>
    </td>
  </tr>
</table>

## 📜 License

GNU GPLv3. See `LICENSE`. Copyright Justin Grimes, [www.github.com/zelon88](https://www.github.com/zelon88).

<p align="center">
  <img src="Documentation/Logos/HRCloud3_square.png" alt="HRCloud3" width="96"><br>
  <a href="https://github.com/zelon88/HRCloud3">HRCloud3</a> by <a href="https://www.HonestRepair.net">HonestRepair</a><br>
  <sub>&lt;3 Open-Source</sub>
</p>
