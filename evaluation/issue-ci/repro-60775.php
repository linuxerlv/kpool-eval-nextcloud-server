<?php
declare(strict_types=1);
namespace OCA\User_LDAP {
    class Connection {
        public array $ldapAttributesForUserSearch = ['displayName', 'uid'];
        public string $ldapUserDisplayName = 'displayName';
    }
}
namespace OCP {
    class IAppConfig {
        public function getValueBool($app, $key, $default) { return $default; }
    }
}
namespace {
    require __DIR__ . '/LDAPUtility.php';
    require __DIR__ . '/Access.php';
    $class = new ReflectionClass(\OCA\User_LDAP\Access::class);
    $access = $class->newInstanceWithoutConstructor();
    $access->connection = new \OCA\User_LDAP\Connection();
    $class->getProperty('appConfig')->setValue($access, new \OCP\IAppConfig());
    foreach (['John', 'John ', 'John D'] as $query) {
        echo $access->getFilterPartForUserSearch($query), "\n";
    }
}
