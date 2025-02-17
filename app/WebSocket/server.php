<?php
error_reporting(E_ALL & ~E_DEPRECATED);
require __DIR__ . '/../../vendor/autoload.php';

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use React\EventLoop\Loop;

class DashboardWebSocket implements MessageComponentInterface
{
  protected $clients;

  public function __construct()
  {
    $this->clients = new \SplObjectStorage;
  }

  public function onOpen(ConnectionInterface $conn)
  {
    $this->clients->attach($conn);
    echo "New client connected\n";
  }

  public function onMessage(ConnectionInterface $from, $msg)
  {
    // Broadcast the message to all connected clients
    foreach ($this->clients as $client) {
      $client->send($msg);
    }
  }

  public function onClose(ConnectionInterface $conn)
  {
    $this->clients->detach($conn);
    echo "Client disconnected\n";
  }

  public function onError(ConnectionInterface $conn, \Exception $e)
  {
    echo "Error: {$e->getMessage()}\n";
    $conn->close();
  }

  public function broadcastStats($stats)
  {
    foreach ($this->clients as $client) {
      $client->send(json_encode($stats));
    }
  }
}

// Create event loop
$loop = Loop::get();

// Create WebSocket server with unlimited timeout
$webSocket = new WsServer(new DashboardWebSocket());
$webSocket->enableKeepAlive($loop);

// Create server
$server = IoServer::factory(
  new HttpServer($webSocket),
  8080,
  '0.0.0.0',
  $loop
);

echo "WebSocket server started on port 8080\n";
$server->run();
