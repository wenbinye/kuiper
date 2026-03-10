<?php

namespace kuiper\demo;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\controller\AbstractController;
use kuiper\web\logging\LogFormatterTrait;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

#[Controller]
class IndexController extends AbstractController implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected const TAG = '[' . __CLASS__ . '] ';

    #[GetMapping("/")]
    public function index(): void
    {
        $this->logger->info(static::TAG . "hello");
        $this->getResponse()->getBody()->write("Hello world!\n");
    }
}