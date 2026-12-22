==========================
Rule ``file_header_order``
==========================

Ensures that the file-level docblock appears before declare statements.

Description
-----------

PSR-12 Section 3 requires the file-level docblock to precede declare statements.
 A docblock written directly against the following statement is left in place. 
Only statement declares are considered; block declares are left untouched.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -declare(strict_types=1);

    /**
     * Bootstrap for the application.
     */
   +
   +declare(strict_types=1);

    namespace App;

Example #2
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -declare(ticks=1);
   -declare(strict_types=1);

    /**
     * Bootstrap for the application.
     */
   +
   +declare(ticks=1);
   +declare(strict_types=1);

    namespace App;

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Basic\\FileHeaderOrderFixer <./../../../src/Fixer/Basic/FileHeaderOrderFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Basic\\FileHeaderOrderFixerTest <./../../../tests/Fixer/Basic/FileHeaderOrderFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
