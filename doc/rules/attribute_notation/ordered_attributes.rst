===========================
Rule ``ordered_attributes``
===========================

Sorts attributes using the configured sort algorithm.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following options: ``order``,
``secondary_sort``, ``sort_algorithm``.

Configuration
-------------

``order``
~~~~~~~~~

A list of FQCNs of attributes defining the desired order used when custom
sorting algorithm is configured.

Allowed types: ``list<string>``

Default value: ``[]``

``secondary_sort``
~~~~~~~~~~~~~~~~~~

Whether an alphabetical sort should be applied when the custom sort results in
identical positions.

Allowed types: ``bool``

Default value: ``false``

Default value (future-mode): ``true``

``sort_algorithm``
~~~~~~~~~~~~~~~~~~

How the attributes should be sorted.

Allowed values: ``'alpha'`` and ``'custom'``

Default value: ``'alpha'``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php

   -#[Foo]
    #[Bar(3)]
   -#[Qux(new Bar(5))]
    #[Corge(a: 'test')]
   +#[Foo]
   +#[Qux(new Bar(5))]
    class Sample1 {}

    #[
   -    Foo,
        Bar(3),
   -    Qux(new Bar(5)),
        Corge(a: 'test'),
   +    Foo,
   +    Qux(new Bar(5)),
    ]
    class Sample2 {}

Example #2
~~~~~~~~~~

With configuration: ``['sort_algorithm' => 'custom', 'order' => ['A\\B\\Qux', 'A\\B\\Bar', 'A\\B\\Corge']]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php

    use A\B\Foo;
    use A\B\Bar as BarAlias;
    use A\B as AB;

   -#[Foo]
   -#[BarAlias(3)]
    #[AB\Qux(new Bar(5))]
   +#[BarAlias(3)]
    #[\A\B\Corge(a: 'test')]
   +#[Foo]
    class Sample1 {}

Example #3
~~~~~~~~~~

With configuration: ``['sort_algorithm' => 'custom', 'order' => ['*', 'D\\E\\F\\Baz', 'D\\E\\F\\Qux', 'A\\B\\C\\*', 'G\\H\\I\\G*'], 'secondary_sort' => true]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php

   -#[\A\B\C\Foo]
   +#[\G\H\I\Corge]
   +#[\G\H\I\Quux]
   +#[\D\E\F\Baz]
   +#[\D\E\F\Qux]
    #[\A\B\C\Bar]
   -#[\G\H\I\Grault]
   +#[\A\B\C\Foo]
    #[\G\H\I\Garply]
   -#[\D\E\F\Qux]
   -#[\D\E\F\Baz]
   -#[\G\H\I\Quux]
   -#[\G\H\I\Corge]
   +#[\G\H\I\Grault]
    class Sample1 {}

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\AttributeNotation\\OrderedAttributesFixer <./../../../src/Fixer/AttributeNotation/OrderedAttributesFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\AttributeNotation\\OrderedAttributesFixerTest <./../../../tests/Fixer/AttributeNotation/OrderedAttributesFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
