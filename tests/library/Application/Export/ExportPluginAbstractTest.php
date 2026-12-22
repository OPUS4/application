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
 * @copyright   Copyright (c) 2019, OPUS 4 development team
 * @license     http://www.gnu.org/licenses/gpl.html General Public License
 */

use PHPUnit\Framework\Attributes\DataProvider;

class Application_Export_ExportPluginAbstractTest extends ControllerTestCase
{
    /** @var bool */
    protected $configModifiable = true;

    public function testIsAccessRestrictedDefaultDisabled()
    {
        $stub = $this->getStub();

        $stub->setConfig(new Zend_Config([]));
        $this->assertFalse($stub->isAccessRestricted());
    }

    /**
     * @param bool|int $optionValue
     */
    #[DataProvider('enabledOptions')]
    public function testIsAccessRestrictedEnabled($optionValue)
    {
        $this->enableSecurity();

        $stub = $this->getStub();

        $this->setAdminOnly($optionValue);

        $this->assertTrue($stub->isAccessRestricted());
    }

    /**
     * @param bool|int $optionValue
     */
    #[DataProvider('disabledOptions')]
    public function testIsAccessRestrictedDisabled($optionValue)
    {
        $this->enableSecurity();

        $stub = $this->getStub();

        $this->setAdminOnly($optionValue);

        $this->assertFalse($stub->isAccessRestricted());
    }

    public static function enabledOptions(): array
    {
        return [[true], [1]];
    }

    public static function disabledOptions(): array
    {
        return [[false], [0]];
    }

    /**
     * @param bool|int $optionValue
     */
    private function setAdminOnly($optionValue)
    {
        $this->adjustConfiguration(['adminOnly' => $optionValue]);
    }

    private function getStub(): Application_Export_ExportPluginAbstract
    {
        return new class extends Application_Export_ExportPluginAbstract {
            /**
             * @return int
             */
            public function execute()
            {
                return 0;
            }
        };
    }
}
