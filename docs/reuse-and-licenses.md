# Reused software and licenses

The application uses PHP's built-in features and a MySQL-compatible database. It has no Composer packages, frontend framework, external API, downloaded font, or bundled JavaScript library. The CSS and browser photo preview are part of the project source.

## Software used by the project

| Software | How it is used | License or terms |
|---|---|---|
| PHP, including PDO and fileinfo | Runs the pages, connects to the database, checks images, and handles sessions and passwords | The tested PHP 8.4.27 package includes PHP License 3.01 notices, Zend Engine 2.00 notices, and separate notices for bundled components such as libmagic under its BSD two-clause license. PHP's current licensing page also explains the later BSD-3-Clause license and upgrade option. Use the notices supplied with the installed release. |
| MariaDB Server | Stores users, reports, and claims in the XAMPP environment | GPL version 2. The server's third-party components have their own notices. |
| Apache HTTP Server | Runs the local website through XAMPP | Apache License 2.0 |
| XAMPP | Installs the local web and database environment | The compilation is GPL; each included product keeps its own license. |
| phpMyAdmin | Imports and inspects the local database | GPL version 2 |
| Git | Tracks changes and branches | GPL version 2, with compatible licenses for some components |
| GitHub | Hosts the repository and pull requests | GitHub Terms of Service |
| GitHub Desktop | Helps team members clone, switch branches, pull, and push | MIT for its source, with separate notices for bundled components. It is a development tool, not part of the website. |
| Visual Studio Code | Edits the source files | Microsoft's VS Code distribution uses Microsoft Software License Terms. The Code OSS source is MIT licensed. |
| Mermaid | Displays text-based UML diagrams in the Markdown documentation | MIT. The Mermaid library is not bundled with the website. |

PDO, sessions, `password_hash()`, `password_verify()`, and `random_bytes()` are provided by PHP. Their use avoids writing a password algorithm, SQL driver, or random-number generator ourselves. The browser provides the photo preview's File and URL APIs.

## What is distributed

The submission contains the team's application source, schema, documentation, and report. It does not contain XAMPP, PHP, Apache, MariaDB, VS Code, Git, or their installers. It also excludes local passwords, session files, real uploads, and database records.

Using these separately installed tools does not give the application a single combined license. The application source remains under its authors' copyright; the team has not added an open-source reuse license. Any future release of the application under a new license should be agreed by the authors.

When distributing a third-party tool or copied library in a later release, keep its license and copyright notices, include required notices, and check the conditions for that specific version. The present submission links to the tools rather than repackaging them.

## Sources

Official pages checked during the final review on 30 November 2026:

- [PHP licensing and earlier versions](https://www.php.net/license/)
- [PHP License 3.01 for earlier releases](https://www.php.net/license/3_01.txt)
- [Bundled libmagic license](https://github.com/php/php-src/blob/PHP-8.4/ext/fileinfo/libmagic/LICENSE)
- [MariaDB Server licensing](https://github.com/MariaDB/server#licensing)
- [Apache HTTP Server license](https://httpd.apache.org/docs/2.4/license.html)
- [XAMPP compilation and component licenses](https://www.apachefriends.org/about.html)
- [phpMyAdmin license](https://www.phpmyadmin.net/license/)
- [Git source and license information](https://github.com/git/git#readme)
- [GitHub Terms of Service](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service)
- [GitHub Desktop source and notices](https://github.com/desktop/desktop/blob/development/LICENSE)
- [Visual Studio Code license](https://code.visualstudio.com/license)
- [Mermaid MIT license](https://github.com/mermaid-js/mermaid/blob/develop/LICENSE)
