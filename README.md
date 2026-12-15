# Cas connection Bundle

The bundle make and authenicator with and phpCas based on the login of user.
If you want multiple authenticator anser yes for `does need passwords => yes`.

[offical documentation](https://symfony.com/doc/current/security.html).

## Requirements
 - PHP 8.4 or higher
 - Symfony `^7.4 || ^8.0`
 - `apereo/phpcas` `^1.6.2`

## installation
The authenticator use 2 role:
 - USER
 - ADMIN

Applications that use Symfony Flex
----------------------------------
Open a command console, enter your project directory and execute:

```console
$ composer require dsi-iepg/cas-connection
```

-------------------------------
Create `User` with `login`
```console
$ php bin/console make:user
```
   - name class => User
   - store user data in the database => yes
   - property name => any (the templates use `getUserIdentifier()`)
   - does need passwords => no

-------------------------------
make and play migrations with Doctrine.

## files modifications

Add in `config/bundles.php`
```
    return [
      ...
        Iepg\Bundle\Cas\CasConnectionBundle::class => ['all' => true],
    ]
```

Add in `.env`
```
#.env
...
#### Parameters for CAS connection ###
CAS_HOST=cas-adresse.com
# This value is optional
# If it's empty the path will the base url"
# example: scheme://httpHost+BasePath"
CAS_PATH=
# Default value 443"
CAS_PORT=443
# This value is optional
# CAS protocol: '2.0' (default) or '3.0', use '3.0' with roles.mapping (CAS attributes)
CAS_VERSION=2.0
# This value is optional
# if it's 'false' the CAS server certificate is NOT validated
# THIS SETTING IS NOT RECOMMENDED FOR PRODUCTION!
CAS_CA=true
# This value is optional (see "CA certificate" below)
# empty: the CA bundle of the system is used
# relative path: from the project directory, example config/cas/ca.pem
CAS_CA_PATH=
# this value is optional. You can custome the NAME of the dispatcher route
# Where does the user go according to his role 
# The default value is 'cas_dispatcher', also used if the route you name does not exist
CAS_DISPATCHER_NAME=
# this value is optional. You can custom the NAME of the route displayed when a user is successfully
# authenticated by CAS but is unknown to this application (or has no role with roles.mapping)
# The default value is 'cas_unknow-home', also used if the route you name does not exist
# Your route MUST be public (PUBLIC_ACCESS), otherwise the user loops between it and the CAS login
CAS_USER_UNKNOW=
# this value is optional. Name of the CAS attribute read by roles.mapping (empty or default: seeAlso)
# roles.mapping and user_attributes are lists: they stay in config/packages/cas_connection.yaml
CAS_ROLES_ATTRIBUTE=seeAlso
#### end of Cas-connection ####
...
```

Add in `config/packages/security.yaml`

```
#config/packages/security.yaml
...
   firewalls:
      main:
         provider: app_user_provider
         custom_authenticator: Iepg\Bundle\Cas\Controller\CasAuthenticator
...
```

Or if you use multiple authenticators
```
#config/packages/security.yaml
   ...
   firewalls:
      main:
         ...
         #choose the first authenticator you want.
         entry_point: App\Security\AppAuthenticator
         custom_authenticator: 
               - Iepg\Bundle\Cas\Controller\CasAuthenticator
               - App\Security\AppAuthenticator
         ...
```
And add 
```
 access_control:
        - { path: ^/cas_, roles: PUBLIC_ACCESS  }
        - ...
```
WARNING! For attention reasons, please avoid starting your own route with 'cas_'

## add Files

Add file in `config/packages/cas_connection.yaml`
```
#config/packages/cas_connection.yaml
cas_connection:
    cas_host: "%env(CAS_HOST)%"
    cas_path: "%env(CAS_PATH)%"
    cas_port: "%env(int:CAS_PORT)%"
    cas_version: "%env(CAS_VERSION)%"
    cas_ca: "%env(bool:CAS_CA)%"
    cas_ca_path: "%env(CAS_CA_PATH)%"
    cas_dispatcher_name: "%env(CAS_DISPATCHER_NAME)%"
    cas_user_unknown: "%env(CAS_USER_UNKNOW)%"

twig:
    paths:
        "%kernel.project_dir%/vendor/dsi-iepg/cas-connection/src/Resources/views": cas_connection

```

This file is the only source of the bundle configuration: every key except `cas_host` is optional
and can be removed (with its `.env` variable) to use the default value.

Add in file `config/routes.yaml`

``` yaml
#config/routes.yaml
cas_connection:
    resource: '@CasConnectionBundle/Resources/config/routes.yaml'
```

The bundle declares the routes `cas_login`, `cas_dispatcher`, `cas_unknow-home` and `cas_logout`.
No prefix is applied: if you add `prefix: /xxx`, the URLs become `/xxx/cas_login`...

## redirection after login

If an anonymous user requests a protected page, he is sent back to this page once authenticated
(target path stored by the firewall). Otherwise he goes to the dispatcher route.

## logout

Enable the logout on your firewall in `config/packages/security.yaml`, the bundle listens to `LogoutEvent`
and redirects the user to the logout of the CAS server.

``` yaml
#config/packages/security.yaml
   firewalls:
      main:
         ...
         logout:
            path: cas_logout
```

No custom subscriber is needed anymore (the former `logoutSubcriber.php` can be deleted).

## roles from a CAS attribute

Instead of storing users and roles in a database, the roles can be given by a CAS attribute,
for example the groups sent in `seeAlso` by the UGA CAS server.

``` yaml
#config/packages/cas_connection.yaml
cas_connection:
    ...
    cas_version: '3.0'
    roles:
        # name of the CAS attribute (default seeAlso)
        attribute: "%env(CAS_ROLES_ATTRIBUTE)%"
        # role => values of the attribute giving this role
        mapping:
            ROLE_USER:
                - 'cn=iep-personnels,ou=groupes,ou=uga,dc=agalan,dc=org'
            ROLE_ADMIN:
                - 'cn=iep-simsu_Appli-RTSIMSU_Role-iep_DSI,ou=groupes,ou=uga,dc=agalan,dc=org'
```

``` yaml
#config/packages/security.yaml
security:
    providers:
        cas_user_provider:
            id: Iepg\Bundle\Cas\Security\CasUserProvider
    firewalls:
        main:
            provider: cas_user_provider
            custom_authenticator: Iepg\Bundle\Cas\Controller\CasAuthenticator
```

 - The mapping is enabled as soon as `roles.mapping` is not empty, and then requires `CasUserProvider`:
   with a Doctrine provider the user is lost on the next request.
 - Values are compared exactly (full DN, case sensitive): no prefix, no wildcard.
 - A user is given every role whose list contains one of their values. **Nobody gets a role by default, not even `ROLE_USER`**:
   a user authenticated by CAS without any matching value is sent to `cas_unknow-home` (or the route of `CAS_USER_UNKNOW`).
   Forgetting `ROLE_USER` in the mapping locks everybody out.
 - Roles are computed at login and kept for the whole session: a user removed from a group
   keeps their roles until they log out (see "emergency logout" below).
 - Roles become as trustworthy as the connection to the CAS server: do not use the mapping with `CAS_CA=false`.

### keep some CAS attributes on the user

With `roles.mapping`, the user (`CasUser`) only knows its login and roles. To display the name or send an email,
list the CAS attributes to keep (whitelist, empty by default, requires `roles.mapping`):

``` yaml
#config/packages/cas_connection.yaml
cas_connection:
    ...
    user_attributes: [displayName, email]
```

 - Only the listed attributes are stored in the session (not the IP address, the user agent or all the groups).
 - Like the roles, they are read at login and kept for the whole session.
 - `getAttribute('email')` always returns a list (empty if the attribute is not kept or not sent by CAS),
   `getFirstAttribute('displayName')` returns a string or `null`:

``` twig
{{ app.user.firstAttribute('displayName') ?? app.user.userIdentifier }}
```

## custom user resolver

To build your own user from the CAS login (roles and data from a web service, a database, a referential...),
implement `CasUserResolverInterface` and name the service in `user_resolver`:

``` yaml
#config/packages/cas_connection.yaml
cas_connection:
    ...
    cas_version: '3.0'
    user_resolver: App\Security\ReferentialResolver
    # optional: CAS attributes passed to the resolver (whitelist)
    user_attributes: [displayName, email]
    # optional: roles from a CAS attribute, passed to the resolver
    roles:
        mapping:
            ROLE_DEV:
                - 'cn=uga-pers_structureTout-DNUM-DIRSIM-DEV,ou=groupes,ou=uga,dc=agalan,dc=org'
```

``` php
use Iepg\Bundle\Cas\Security\CasIdentity;
use Iepg\Bundle\Cas\Security\CasUserResolutionException;
use Iepg\Bundle\Cas\Security\CasUserResolverInterface;

final class ReferentialResolver implements CasUserResolverInterface
{
    public function resolve(CasIdentity $identity): UserInterface
    {
        // $identity->login, $identity->roles (from roles.mapping), $identity->getFirstAttribute('displayName')
        $responsibilities = $this->referential->for($identity->login); // your own client
        if ([] === $responsibilities && [] === $identity->roles) {
            throw new CasUserResolutionException('no_responsibility', 'Not found in the referential.');
        }

        return new AppUser($identity->login, [...$identity->roles, 'ROLE_USER'], $responsibilities);
    }

    public function supportsClass(string $class): bool
    {
        return AppUser::class === $class;
    }
}
```

``` yaml
#config/packages/security.yaml
security:
    providers:
        cas_user_provider:
            id: Iepg\Bundle\Cas\Security\CasUserProvider
```

 - The resolver is called **once per login**, not on each request: the user is kept as is in the session
   (`CasUserProvider` serves every class accepted by `supportsClass()`), so rights change at the next login only.
 - The resolver decides alone: it receives the roles of `roles.mapping` (possibly none) and returns the roles it keeps.
   Nobody is refused by the bundle: refuse with a `CasUserResolutionException`.
 - `CasUserResolutionException('my_code', 'detail')`: the code (`[a-z0-9_]`, 40 characters max) is displayed on the
   `cas_user_unknown` page ("Error my_code interrupted your sign-in"), the detail goes to the logs only.
   Any other exception thrown by the resolver (timeout of a web service...) refuses the login with the code `error`.
 - The user class must be serializable (it is stored in the session).
 - Without `user_resolver`, `CasUserFactory` is the resolver: a `CasUser` with the mapped roles, refused without role (`no_role`).

### error codes on the "unknown user" page

The bundle stores the code in the session key `CasAuthenticator::ERROR_CODE_SESSION_KEY` before redirecting to the
`cas_user_unknown` route; the bundle page reads and removes it. A custom page can do the same.
Codes of the bundle: `no_role` (mapping without matching role), `unknown_user` (not found by your provider), `error`.

## CA certificate

With `CAS_CA=true` the certificate of the CAS server is validated against:
 - `CAS_CA_PATH` empty: the CA bundle of the system (`openssl.cafile`, `curl.cainfo` or the OpenSSL default file),
   kept up to date by the system. Nothing to follow when the CAS server certificate is renewed.
 - `CAS_CA_PATH` set: this file only. Put the **root CA** that signs the CAS server certificate, never the server certificate
   itself (it is renewed every few weeks). The file can be committed in your application, e.g. `config/cas/ca.pem`:
   it is public. Check its fingerprint when you add it (`openssl x509 -fingerprint -sha256 -noout -in config/cas/ca.pem`)
   and never commit a private key.

To see who issues the CAS server certificate:
```console
$ openssl s_client -connect cas.example.org:443 -showcerts </dev/null
```

## emergency logout

Sessions are not revoked by the bundle. To log everybody out, delete the stored sessions.
Store them in a known place, for example:

``` yaml
#config/packages/framework.yaml
framework:
    session:
        handler_id: session.handler.native_file
        save_path: '%kernel.project_dir%/var/sessions/%kernel.environment%'
```

then delete the files of `var/sessions/prod` (or empty the table / the keys if the sessions are in a database or Redis).
Changing `APP_SECRET` does not log users out.

## upgrade from v2 to v3

 - PHP `^8.5` and Symfony `^7.4 || ^8.0` are now required.
 - The bundle routes are imported with `@CasConnectionBundle/Resources/config/routes.yaml` (see above).
 - The logout is handled by the bundle: enable `logout: path: cas_logout` on your firewall and delete your own `logoutSubcriber.php`.
 - `CAS_USER_UNKNOW` must be defined in your `.env`, even if empty.
 - The user class no longer needs a `login` property.

## upgrade from 3.0 to 3.1

 - The bundle reads its configuration only from `config/packages/cas_connection.yaml` (no more direct `CAS_*` env reads):
   optional keys and their `.env` variables can be removed, `CAS_USER_UNKNOW` is no longer mandatory.
 - New optional keys: `cas_version` and `roles` (see "roles from a CAS attribute").
 - `CAS_CA=true` with an empty `CAS_CA_PATH` now uses the CA bundle of the system (it failed before).
 - A relative `CAS_CA_PATH` is resolved from the project directory. The old resolution from the current directory
   (the DocumentRoot) still works but is deprecated and will be removed in v4: `../certificat` becomes `certificat`.
 - An absolute `CAS_CA_PATH` that does not exist now throws an explicit error.

## upgrade from 3.1.0 to 3.1.1

 - `CAS_USER_UNKNOW` is now used: it names the route displayed to a user authenticated by CAS but unknown to the application.
   If you had set it, check that the route exists and is public (`PUBLIC_ACCESS`), or empty it to keep `cas_unknow-home`.

## upgrade from 3.1 to 3.2

 - New optional key `user_attributes` (see "keep some CAS attributes on the user"). Nothing to change if you do not use it.
 - Users logged in before the upgrade keep their session, without attributes until their next login.
 - `cas_version` and `roles.attribute` can come from `.env` (`CAS_VERSION`, `CAS_ROLES_ATTRIBUTE`). An empty `CAS_VERSION` means 2.0, an empty `CAS_ROLES_ATTRIBUTE` means `seeAlso`.
   `roles.mapping` and `user_attributes` are lists and stay in `cas_connection.yaml`.

## upgrade to 3.2.1

 - PHP `^8.4` is now enough (it was `^8.5`). Nothing to change in your application.

## upgrade to 3.3

 - Nothing to change in your application.
 - New optional key `user_resolver` (see "custom user resolver"). `user_attributes` now also works with `user_resolver`.
 - The "unknown user" page shows an error code (`no_role`, `unknown_user`, `error` or the code of your resolver).
   If you override `index.html.twig`, display `error_code` (or not).
 - `CasUserFactory::create()` is deprecated (use `identity()` then `resolve()`); it still works.

## development

```console
$ composer install
$ vendor/bin/phpunit
```
