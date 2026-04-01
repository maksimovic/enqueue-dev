<?php

namespace Enqueue\Tests\Client;

use Enqueue\Client\Message;
use Enqueue\Client\ProducerInterface;
use Enqueue\Client\SpoolProducer;
use Enqueue\Rpc\Promise;
use Enqueue\Test\ClassExtensionTrait;
use PHPUnit\Framework\TestCase;

class SpoolProducerTest extends TestCase
{
    use ClassExtensionTrait;

    public function testShouldImplementProducerInterface()
    {
        self::assertClassImplements(ProducerInterface::class, SpoolProducer::class);
    }

    public function testShouldQueueEventMessageOnSend()
    {
        $message = new Message();

        $realProducer = $this->createProducerMock();
        $realProducer
            ->expects($this->never())
            ->method('sendEvent')
        ;
        $realProducer
            ->expects($this->never())
            ->method('sendCommand')
        ;

        $producer = new SpoolProducer($realProducer);
        $producer->sendEvent('foo_topic', $message);
        $producer->sendEvent('bar_topic', $message);
    }

    public function testShouldQueueCommandMessageOnSend()
    {
        $message = new Message();

        $realProducer = $this->createProducerMock();
        $realProducer
            ->expects($this->never())
            ->method('sendEvent')
        ;
        $realProducer
            ->expects($this->never())
            ->method('sendCommand')
        ;

        $producer = new SpoolProducer($realProducer);
        $producer->sendCommand('foo_command', $message);
        $producer->sendCommand('bar_command', $message);
    }

    public function testShouldSendQueuedEventMessagesOnFlush()
    {
        $message = new Message();
        $message->setScope('third');

        $realProducer = $this->createProducerMock();
        $sendEventMatcher = $this->exactly(3);
        $realProducer
            ->expects($sendEventMatcher)
            ->method('sendEvent')
            ->willReturnCallback(function ($topic, $body) use ($sendEventMatcher, $message) {
                match ($sendEventMatcher->numberOfInvocations()) {
                    1 => $this->assertEquals(['foo_topic', 'first'], [$topic, $body]),
                    2 => $this->assertEquals(['bar_topic', ['second']], [$topic, $body]),
                    3 => $this->assertSame($message, $body),
                };
            })
        ;
        $realProducer
            ->expects($this->never())
            ->method('sendCommand')
        ;

        $producer = new SpoolProducer($realProducer);

        $producer->sendEvent('foo_topic', 'first');
        $producer->sendEvent('bar_topic', ['second']);
        $producer->sendEvent('baz_topic', $message);

        $producer->flush();
    }

    public function testShouldSendQueuedCommandMessagesOnFlush()
    {
        $message = new Message();
        $message->setScope('third');

        $realProducer = $this->createProducerMock();
        $sendCommandMatcher = $this->exactly(3);
        $realProducer
            ->expects($sendCommandMatcher)
            ->method('sendCommand')
            ->willReturnCallback(function ($command, $body) use ($sendCommandMatcher, $message) {
                match ($sendCommandMatcher->numberOfInvocations()) {
                    1 => $this->assertEquals(['foo_command', 'first'], [$command, $body]),
                    2 => $this->assertEquals(['bar_command', ['second']], [$command, $body]),
                    3 => $this->assertSame($message, $body),
                };
            })
        ;

        $producer = new SpoolProducer($realProducer);

        $producer->sendCommand('foo_command', 'first');
        $producer->sendCommand('bar_command', ['second']);
        $producer->sendCommand('baz_command', $message);

        $producer->flush();
    }

    public function testShouldSendImmediatelyCommandMessageWithNeedReplyTrue()
    {
        $message = new Message();
        $message->setScope('third');

        $promise = $this->createMock(Promise::class);

        $realProducer = $this->createProducerMock();
        $realProducer
            ->expects($this->never())
            ->method('sendEvent')
        ;
        $realProducer
            ->expects($this->once())
            ->method('sendCommand')
            ->with('foo_command', 'first')
            ->willReturn($promise)
        ;

        $producer = new SpoolProducer($realProducer);

        $actualPromise = $producer->sendCommand('foo_command', 'first', true);

        $this->assertSame($promise, $actualPromise);
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|ProducerInterface
     */
    protected function createProducerMock()
    {
        return $this->createMock(ProducerInterface::class);
    }
}
