<?php

use Symfony\Component\Yaml\Yaml;

/**
 * Event module class
 *
 * @package munkireport
 * @author AvB
 **/
class Event_controller extends Module_controller
{
    private $conf;
    
    public function __construct()
    {
        if (! $this->authorized()) {
            $out['items'] = array();
            $out['reload'] = true;
            $out['error'] = 'Session expired: please login';
            $obj = new View();
            $obj->view('json', array('msg' => $out));

            die();
        }
        // Add local config
        configAppendFile(__DIR__ . '/config.php', 'event');
        $this->module_path = dirname(__FILE__) .'/';

        try {
            $this->conf = Yaml::parseFile(conf('event')['config_path']);
        } catch (\Exception $e) {
           $this->conf = [];
        }
    }

    public function index()
    {
        echo "You've loaded the Event module!";
    }
    
    private function hasFilter()
    {
        return array_key_exists('filter', $this->conf) && 
            is_array($this->conf['filter']);
    }
    
    private function createFilter($query, $filter)
    {
        foreach ($filter as $module => $types) {
            if (is_array($types) && count($types)) {
                // Exclude only the configured types for this module.
                // Keep rows from other modules and non-filtered types.
                $query->where(function ($query) use ($module, $types) {
                    $query->where('module', '<>', $module)
                        ->orWhereNotIn('type', $types);
                });
            } else {
                // Empty type list means exclude the whole module.
                $query->where('module', '<>', $module);
            }
        }

        return $query;
    }

    /**
     * Get Event
     *
     * @author AvB
     **/
    public function get($limit = 0)
    {
        // Cap widget payload size; path segment is untrusted.
        $limit = (int) $limit;
        if ($limit < 0) {
            $limit = 0;
        } elseif ($limit > 200) {
            $limit = 200;
        }

        $queryobj = Event_model::select(
                'event.serial_number', 'module', 'type', 'msg', 'data',
                'event.timestamp', 'machine.computer_name',
                // One join avoids N client round-trips for -100x filter details.
                'munkireport.error_json as munkireport_error_json',
                'munkireport.warning_json as munkireport_warning_json'
            )
            ->join('machine', 'machine.serial_number', '=', 'event.serial_number')
            ->leftJoin('munkireport', 'munkireport.serial_number', '=', 'event.serial_number')
            ->filter()
            ->orderBy('event.timestamp', 'desc');
        if ($limit) {
            $queryobj->limit($limit);
        }
        if ($this->hasFilter()) {
            $this->createFilter($queryobj, $this->conf['filter']);
        }
        // dumpQuery($queryobj);
        $obj = new View();
        $obj->view('json', [
          'msg' => [
            'error' => '',
            'items' => $queryobj->get()->toArray(),
          ]
        ]);
    }
} // END class Event_controller
