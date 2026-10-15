<?php
$finder = (new PhpCsFixer\Finder())->in([__DIR__.'/src', __DIR__.'/tests', __DIR__.'/migrations'])
    ->exclude(['asset', 'pages', 'components']);
return (new PhpCsFixer\Config())->setRules(['@Symfony' => true])->setFinder($finder)->setCacheFile('/tmp/portfolio-php-cs-fixer.cache');
