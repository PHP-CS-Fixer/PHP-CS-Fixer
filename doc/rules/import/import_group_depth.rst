===========================
Rule ``import_group_depth``
===========================

Grouped imports must not exceed the configured depth.

Description
-----------

Grouped imports must not exceed the configured namespace depth. PSR-12 §3
requires grouped imports to have a maximum depth of two.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following option: ``max_depth``.

Configuration
-------------

``max_depth``
~~~~~~~~~~~~~

Maximum namespace depth inside a grouped import.

Allowed types: ``int``

Default value: ``2``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -use Vendor\Package\SomeNamespace\{
   -    SubnamespaceOne\AnotherNamespace\ClassA,
   -    SubnamespaceOne\ClassB,
   -    ClassZ,
   -};
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\AnotherNamespace\ClassA;
   +use Vendor\Package\SomeNamespace\{SubnamespaceOne\ClassB, ClassZ};

Example #2
~~~~~~~~~~

With configuration: ``['max_depth' => 0]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -use Vendor\Package\SomeNamespace\{
   -    SubnamespaceOne\AnotherNamespace\ClassA,
   -    SubnamespaceOne\ClassB,
   -    ClassZ,
   -};
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\AnotherNamespace\ClassA;
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\ClassB;
   +use Vendor\Package\SomeNamespace\ClassZ;

Example #3
~~~~~~~~~~

With configuration: ``['max_depth' => 1]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -use Vendor\Package\SomeNamespace\{
   -    SubnamespaceOne\AnotherNamespace\ClassA,
   -    SubnamespaceOne\ClassB,
   -    ClassZ,
   -};
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\AnotherNamespace\ClassA;
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\ClassB;
   +use Vendor\Package\SomeNamespace\ClassZ;

Example #4
~~~~~~~~~~

With configuration: ``['max_depth' => 2]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -use Vendor\Package\SomeNamespace\{
   -    SubnamespaceOne\AnotherNamespace\ClassA,
   -    SubnamespaceOne\ClassB,
   -    ClassZ,
   -};
   +use Vendor\Package\SomeNamespace\SubnamespaceOne\AnotherNamespace\ClassA;
   +use Vendor\Package\SomeNamespace\{SubnamespaceOne\ClassB, ClassZ};

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Import\\ImportGroupDepthFixer <./../../../src/Fixer/Import/ImportGroupDepthFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Import\\ImportGroupDepthFixerTest <./../../../tests/Fixer/Import/ImportGroupDepthFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
