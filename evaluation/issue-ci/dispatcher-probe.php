<?php
declare(strict_types=1);

// Only collaborators are doubled. The dispatcher's argument conversion and the
// pinned dependency enum run as shipped. No HTTP middleware or database here.
namespace OCP { class IRequest { public array $params = []; public function getParam($key, $default) { return $this->params[$key] ?? $default; } } }
namespace OCP\AppFramework { class Controller {} }
namespace OCP\AppFramework\Http { class Response { public function __construct(public mixed $value) {} } }
namespace OCP\Diagnostics { class IEventLogger { public function start(...$args) {} public function end(...$args) {} } }
namespace Psr\Container { class ContainerInterface { public function has($type) { return false; } } }
namespace OC\AppFramework\Utility {
    class ControllerMethodReflector {
        public \ReflectionParameter $parameter;
        public function getParameters() { return ['direction' => $this->parameter->getDefaultValue()]; }
        public function getType($param) { return $this->parameter->getType()->getName(); }
    }
}
namespace {
    if (!enum_exists('SortDirection')) { require __DIR__ . '/SortDirection.php'; }
    require $argv[1] . '/lib/public/AppFramework/Http/InvalidEnumParameterException.php';
    require $argv[1] . '/lib/private/AppFramework/Http/Dispatcher.php';
    use OCP\AppFramework\Http\Response;
    class Sample extends OCP\AppFramework\Controller {
        public function nullable(?SortDirection $direction = null): Response { return new Response($direction); }
        public function preset(SortDirection $direction = SortDirection::Ascending): Response { return new Response($direction); }
    }
    $cls = new ReflectionClass(OC\AppFramework\Http\Dispatcher::class);
    $dispatcher = $cls->newInstanceWithoutConstructor();
    $reflector = new OC\AppFramework\Utility\ControllerMethodReflector();
    $request = new OCP\IRequest();
    foreach (['reflector' => $reflector, 'request' => $request, 'appContainer' => new Psr\Container\ContainerInterface(), 'eventLogger' => new OCP\Diagnostics\IEventLogger()] as $name => $dep) {
        $cls->getProperty($name)->setValue($dispatcher, $dep);
    }
    $controller = new Sample();
    $failed = 0;
    foreach ([['nullable', [], 'null'], ['preset', [], 'Ascending'], ['nullable', ['direction'=>'dEsC'], 'Descending'], ['preset', ['direction'=>'asc'], 'Ascending'], ['preset', ['direction'=>'oops'], 'OCP\\AppFramework\\Http\\InvalidEnumParameterException']] as [$method, $params, $want]) {
        $request->params = $params;
        $reflector->parameter = (new ReflectionMethod($controller, $method))->getParameters()[0];
        try {
            $response = $cls->getMethod('executeController')->invoke($dispatcher, $controller, $method);
            $got = $response->value?->name ?? 'null';
        } catch (Throwable $error) { $got = get_class($error); }
        $ok = $want === $got;
        printf("%s %s %s expected=%s actual=%s\n", $ok ? 'PASS':'FAIL', $method, json_encode($params), $want, $got);
        if (!$ok) { $failed++; }
    }
    exit($failed ? 1 : 0);
}
