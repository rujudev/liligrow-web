<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class ServiceFactory
{

    private static $service_factory = null;

    private $services = [];

    public static function get_instance()
    {
        if (!self::$service_factory instanceof self) {
            self::$service_factory = new self;
        }
        return self::$service_factory;
    }

    public function &get($class)
    {
        if (!$this->has($class)) {
            $obj = new $class();
            $this->add($class, $obj);
        }
        return $this->services[$class];
    }

    public function has($class)
    {
        return isset($this->services[$class]);
    }

    public function add($class, &$service)
    {
        $this->services[$class] = $service;
    }
}