<?php
declare(strict_types=1);

namespace OCP {
    class IConfig {
        public array $values = [];
        public function deleteAppValue($app, $key) { unset($this->values[$key]); }
        public function setAppValue($app, $key, $value) { $this->values[$key] = $value; }
    }
    class ICacheFactory {}
    class ITempManager {}
    class IURLGenerator {}
}
namespace OCP\Files\SimpleFS {
    class ISimpleFolder {
        public function getFolder($name) { return $this; }
        public function newFile($name) { return new class { public function putContent($bytes) {} }; }
        public function getFile($name) { throw new \OCP\Files\NotFoundException(); }
    }
}
namespace OCP\Files {
    class NotFoundException extends \Exception {}
    class IAppData {
        public function getFolder($name) { return new SimpleFS\ISimpleFolder(); }
    }
}
namespace OCP\AppFramework\Services { class IAppConfig {} }
namespace Psr\Log { class LoggerInterface { public function warning($message) {} } }
namespace OCA\Theming\Service { class BackgroundService {} }
namespace {
    require __DIR__ . '/ImageManager.php';
    $config = new \OCP\IConfig();
    $manager = new \OCA\Theming\ImageManager($config, new \OCP\Files\IAppData(), new \OCP\IURLGenerator(),
        new \OCP\ICacheFactory(), new \Psr\Log\LoggerInterface(), new \OCP\ITempManager(),
        new \OCA\Theming\Service\BackgroundService(), new \OCP\AppFramework\Services\IAppConfig());
    $fixture = tempnam(sys_get_temp_dir(), 'logo');
    $fail = 0;
    foreach (['0 0 202 52', '-1 -1 202 52', '0.5 0 202 52', '0,0,202,52'] as $viewBox) {
        file_put_contents($fixture, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $viewBox . '"><rect width="2" height="2"/></svg>');
        $mime = $manager->updateImage('logo', $fixture);
        $actual = $config->values['logoDimensions'] ?? '(missing)';
        printf("%s viewBox=%s mime=%s expected=202x52 actual=%s\n", $actual === '202x52' ? 'PASS' : 'FAIL', $viewBox, $mime, $actual);
        $fail += (int)($actual !== '202x52');
    }
    unlink($fixture);
    exit((int)($fail > 0));
}
