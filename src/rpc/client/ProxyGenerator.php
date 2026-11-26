<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\rpc\client;

use kuiper\swoole\pool\GeneratedClass;
use Laminas\Code\Generator\ClassGenerator;
use Laminas\Code\Generator\MethodGenerator;
use Laminas\Code\Generator\ParameterGenerator;

class ProxyGenerator implements ProxyGeneratorInterface
{
    /**
     * @param class-string $interfaceName
     * @param array<mixed> $context
     */
    public function generate(string $interfaceName, array $context = []): GeneratedClass
    {
        $reflection = new \ReflectionClass($interfaceName);
        if (!$reflection->isInterface()) {
            throw new \InvalidArgumentException("{$interfaceName} must be an interface");
        }

        $proxyClassName = $this->generateProxyClassName($interfaceName);
        $generator = new ClassGenerator();
        $generator->setName($proxyClassName);
        $generator->setImplementedInterfaces([$interfaceName]);

        $factoryParam = new ParameterGenerator('rpcExecutorFactory', RpcExecutorFactoryInterface::class);
        $generator->addPropertyFromGenerator(
            new \Laminas\Code\Generator\PropertyGenerator('rpcExecutorFactory', null, \Laminas\Code\Generator\PropertyGenerator::FLAG_PRIVATE)
        );
        $constructor = new MethodGenerator('__construct');
        $constructor->setParameter(new ParameterGenerator('rpcExecutorFactory', RpcExecutorFactoryInterface::class));
        $constructor->setBody('$this->rpcExecutorFactory = $rpcExecutorFactory;');
        $generator->addMethodFromGenerator($constructor);

        foreach ($reflection->getMethods() as $method) {
            if ($method->isConstructor() || $method->isDestructor()) {
                continue;
            }

            $methodGenerator = $this->generateMethod($method);
            $generator->addMethodFromGenerator($methodGenerator);
        }

        $code = "<?php\n\ndeclare(strict_types=1);\n\n"
            .$generator->generate();

        return new GeneratedClass($proxyClassName, $code);
    }

    private function generateMethod(\ReflectionMethod $method): MethodGenerator
    {
        $methodGenerator = new MethodGenerator($method->getName());

        foreach ($method->getParameters() as $param) {
            $paramType = $param->getType();
            $paramGenerator = new ParameterGenerator(
                name: $param->getName(),
                type: $paramType instanceof \ReflectionNamedType ? $paramType->getName() : null,
                defaultValue: $param->isDefaultValueAvailable() ? $param->getDefaultValue() : null,
                passByReference: $param->isPassedByReference(),
            );
            $methodGenerator->setParameter($paramGenerator);
        }

        $returnType = $method->getReturnType();
        // 只有具名返回类型才能声明；联合/交叉类型不声明返回类型，但仍然要返回值
        $namedReturnType = $returnType instanceof \ReflectionNamedType ? $returnType : null;
        $isVoid = null !== $namedReturnType && 'void' === $namedReturnType->getName();

        $methodName = $method->getName();
        $callArgs = $this->buildCallArguments($method);

        if ($isVoid) {
            $body = "\$this->rpcExecutorFactory->createExecutor(\$this, '{$methodName}', [{$callArgs}])->execute();";
        } else {
            $body = "\$result = \$this->rpcExecutorFactory->createExecutor(\$this, '{$methodName}', [{$callArgs}])->execute();\n    return \$result;";
        }

        $methodGenerator->setBody($body);

        if (null !== $namedReturnType) {
            $methodGenerator->setReturnType($namedReturnType->getName());
        }

        return $methodGenerator;
    }

    private function buildCallArguments(\ReflectionMethod $method): string
    {
        $parts = [];
        foreach ($method->getParameters() as $param) {
            $name = '$'.$param->getName();
            if ($param->isPassedByReference()) {
                $name = '&'.$name;
            }
            $parts[] = "'".$param->getName()."' => ".$name;
        }

        return implode(', ', $parts);
    }

    private function generateProxyClassName(string $interfaceName): string
    {
        $parts = explode('\\', $interfaceName);
        $shortName = end($parts);

        return '\\kuiper\\rpc\\client\\generated\\'.$shortName.'Proxy';
    }
}
