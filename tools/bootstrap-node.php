<?php
// Copyright (C) 2026 W5UOK. SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

final class NmBootstrapNode
{
    public static function configured(array $config): array
    {
        $nodes = $config['nodes'] ?? [];
        if (!is_array($nodes) || !array_is_list($nodes) || count($nodes) > 128) {
            throw new RuntimeException('The saved NodeMin node list needs administrator review.');
        }
        $seen = [];
        foreach ($nodes as $entry) {
            $node = is_array($entry) ? ($entry['number'] ?? null) : null;
            if (!is_string($node) || preg_match('/^[0-9]{3,10}$/D', $node) !== 1 || isset($seen[$node])) {
                throw new RuntimeException('The saved NodeMin node list needs administrator review.');
            }
            $seen[$node] = true;
        }
        return $nodes;
    }

    public static function running(string $output): array
    {
        if (strlen($output) > 131072) {
            throw new RuntimeException('The local ASL3 response exceeded its limit.');
        }
        preg_match_all('/^\h*([0-9]{3,10})\h*\r?$/m', $output, $matches);
        $nodes = array_values(array_unique($matches[1]));
        if (count($nodes) < 1 || count($nodes) > 128) {
            throw new RuntimeException('No running local ASL3 nodes were found. Finish ASL3 setup first, then rerun NodeMin setup.');
        }
        return $nodes;
    }

    public static function select(array $nodes, callable $answer): string
    {
        if (count($nodes) === 1) {
            $reply = strtolower(trim($answer('Use local ASL3 node '.$nodes[0].' for NodeMin and Web Radio? [Y/n] ')));
            if (!in_array($reply, ['', 'y', 'yes'], true)) {
                throw new RuntimeException('Node selection cancelled. Existing installation is retained.');
            }
            return $nodes[0];
        }
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $node = trim($answer('Running local nodes: '.implode(', ', $nodes).'. Enter the node number to use: '));
            if (in_array($node, $nodes, true)) {
                return $node;
            }
        }
        throw new RuntimeException('Choose one of the running local ASL3 nodes, then rerun setup.');
    }

    public static function configure(\NodeMin\Installer $installer, string $configPath, callable $probe, callable $answer): array
    {
        \NodeMin\Installer::regularPath($configPath);
        $lockPath = dirname($configPath).'/accounts.lock';
        \NodeMin\Installer::regularPath($lockPath);
        $lock = fopen($lockPath, 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another NodeMin configuration change is running.');
        }
        try {
            return $installer->locked(function () use ($installer, $configPath, $probe, $answer): array {
                \NodeMin\Installer::regularPath($configPath);
                $stat = stat($configPath);
                if (!$stat || $stat['size'] > 262144 || (PHP_OS_FAMILY !== 'Windows' && ($stat['uid'] !== 0 || ($stat['mode'] & 0022) !== 0))) {
                    throw new RuntimeException('The private NodeMin configuration needs administrator review.');
                }
                $before = \NodeMin\Installer::read($configPath);
                $config = json_decode($before, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($config)) {
                    throw new RuntimeException('The private NodeMin configuration is invalid.');
                }
                $existing = self::configured($config);
                if ($existing !== []) {
                    return ['changed' => false, 'nodes' => array_column($existing, 'number')];
                }
                $node = self::select(self::running($probe()), $answer);
                $config['nodes'] = [['number' => $node, 'name' => 'Node '.$node]];
                $backup = $installer->backups.'/bootstrap-node-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
                \NodeMin\Installer::directory($backup, 0700);
                \NodeMin\Installer::put($backup.'/config.json', $before, 0600);
                if (!hash_equals(hash('sha256', $before), hash_file('sha256', $configPath))) {
                    throw new RuntimeException('NodeMin configuration changed during setup. Rerun setup.');
                }
                \NodeMin\Installer::put($configPath, \NodeMin\Installer::encode($config), $stat['mode'] & 0777, $stat['gid']);
                return ['changed' => true, 'nodes' => [$node], 'backup' => $backup];
            });
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function probe(): string
    {
        $process = proc_open(['/usr/bin/timeout', '-k', '1', '8', '/usr/sbin/asterisk', '-rx', 'rpt localnodes'],
            [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot inspect local ASL3 nodes.');
        }
        $output = stream_get_contents($pipes[1], 131073);
        fclose($pipes[1]);
        $status = proc_close($process);
        if ($status !== 0 || !is_string($output)) {
            throw new RuntimeException('Cannot inspect local ASL3 nodes. Verify ASL3 is running, then rerun setup.');
        }
        return $output;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        if (PHP_SAPI !== 'cli' || !function_exists('posix_geteuid') || posix_geteuid() !== 0 || count($argv) !== 2) {
            throw new RuntimeException('Run through the NodeMin setup script as administrator.');
        }
        umask(0077);
        $package = realpath($argv[1]);
        if ($package === false || !is_file($package.'/lib/Installer.php')) {
            throw new RuntimeException('The verified complete NodeMin package is required.');
        }
        require $package.'/lib/Installer.php';
        $result = NmBootstrapNode::configure(new \NodeMin\Installer($package), '/etc/nodemin/config.json',
            [NmBootstrapNode::class, 'probe'], static function (string $prompt): string {
                fwrite(STDOUT, $prompt);
                $line = fgets(STDIN, 1024);
                if ($line === false) {
                    throw new RuntimeException('No node confirmation received. Rerun setup interactively.');
                }
                return $line;
            });
        echo $result['changed'] ? 'Saved local node: ' : 'Keeping configured node(s): ';
        echo implode(', ', $result['nodes']), "\n";
        if (isset($result['backup'])) {
            echo 'Private node-configuration recovery: ', $result['backup'], "\n";
        }
    } catch (Throwable $error) {
        fwrite(STDERR, 'Stopped: '.$error->getMessage()."\n");
        exit(1);
    }
}
