<?php

/**
 * This file is part of OPUS. The software OPUS has been originally developed
 * at the University of Stuttgart with funding from the German Research Net,
 * the Federal Department of Higher Education and Research and the Ministry
 * of Science, Research and the Arts of the State of Baden-Wuerttemberg.
 *
 * OPUS 4 is a complete rewrite of the original OPUS software and was developed
 * by the Stuttgart University Library, the Library Service Center
 * Baden-Wuerttemberg, the Cooperative Library Network Berlin-Brandenburg,
 * the Saarland University and State Library, the Saxon State Library -
 * Dresden State and University Library, the Bielefeld University Library and
 * the University Library of Hamburg University of Technology with funding from
 * the German Research Foundation and the European Regional Development Fund.
 *
 * LICENCE
 * OPUS is free software; you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software
 * Foundation; either version 2 of the Licence, or any later version.
 * OPUS is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
 * details. You should have received a copy of the GNU General Public License
 * along with OPUS; if not, write to the Free Software Foundation, Inc., 51
 * Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 *
 * @copyright   Copyright (c) 2026, OPUS 4 development team
 * @license     http://www.gnu.org/licenses/gpl.html General Public License
 */

class Application_View_Helper_ResultsPerPageOptionsTest extends ControllerTestCase
{
    /** @var string[] */
    protected $additionalResources = ['view', 'translation'];

    /** @var Application_View_Helper_ResultsPerPageOptions */
    protected $helper;

    public function setUp(): void
    {
        parent::setUp();

        $this->helper = new Application_View_Helper_ResultsPerPageOptions();
        $this->helper->setView($this->getView());
    }

    public function testGetOptions()
    {
        $options = $this->helper->getOptions();

        $this->assertEqualsCanonicalizing(
            ['10' => '10', '20' => '20', '50' => '50', '100' => '100'],
            $options
        );

        foreach ($options as $option => $label) {
            $this->assertEquals($label, $option);
        }
    }

    public function testGetOptionsMalformedList()
    {
        $this->adjustConfiguration([
            'search' => ['resultsPerPageOptions' => '10, , 20, 50,100, 200, , '],
        ]);
        $this->assertEqualsCanonicalizing(
            ['10' => '10', '20' => '20', '50' => '50', '100' => '100', '200' => '200'],
            $this->helper->getOptions()
        );
    }

    public function testGetOptionsEmptyList()
    {
        $this->adjustConfiguration([
            'search' => ['resultsPerPageOptions' => ''],
        ]);
        $this->assertEqualsCanonicalizing(
            ['10' => '10', '20' => '20', '50' => '50', '100' => '100'],
            $this->helper->getOptions()
        );
    }

    public function testGetOptionsTranslateAll()
    {
        $this->useGerman();

        $this->adjustConfiguration([
            'search' => ['resultsPerPageOptions' => '10, 20, 50, 100, all'],
        ]);

        $options = $this->helper->getOptions();

        $this->assertEqualsCanonicalizing(
            ['10' => '10', '20' => '20', '50' => '50', '100' => '100', 'all' => 'Alle'],
            $options
        );

        $this->assertArrayHasKey('all', $options);
        $this->assertEquals('Alle', $options['all']);
    }
}
