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

use PHPUnit\Framework\Attributes\DataProvider;

class Oai_Model_ResumptiontokensTest extends ControllerTestCase
{
    /** @var Oai_Model_Resumptiontokens */
    private $tokenWorker;

    /** @var string */
    private $resumptionPath;

    public function setUp(): void
    {
        parent::setUp();

        $this->resumptionPath = $this->createTestFolder();
        $this->tokenWorker    = new Oai_Model_Resumptiontokens($this->resumptionPath);
    }

    public function testGetResumptionTokenForStoredToken()
    {
        $token = new Oai_Model_Resumptiontoken();
        $token->setMetadataPrefix('oai_dc');
        $token->setDocumentIds([1, 2, 3]);

        $this->tokenWorker->storeResumptionToken($token);

        $loadedToken = $this->tokenWorker->getResumptionToken($token->getResumptionId());

        $this->assertInstanceOf(Oai_Model_Resumptiontoken::class, $loadedToken);
        $this->assertEquals('oai_dc', $loadedToken->getMetadataPrefix());
        $this->assertEquals([1, 2, 3], $loadedToken->getDocumentIds());
    }

    public static function validResumptionIdProvider(): array
    {
        return [
            'minimum length (14 digits)'        => ['99999999900000'],
            'current timestamp (10 + 5 digits)' => ['180000000000000'],
            'counter with 6 digits'             => ['1800000000100000'],
        ];
    }

    /**
     * @param string $resId
     */
    #[DataProvider('validResumptionIdProvider')]
    public function testGetResumptionTokenWithValidId($resId)
    {
        $this->createTokenFile('rs_' . $resId . '.txt');

        $this->assertInstanceOf(
            Oai_Model_Resumptiontoken::class,
            $this->tokenWorker->getResumptionToken($resId)
        );
        $this->assertTrue($this->tokenWorker->validateResumptionToken($resId));
    }

    public function testGetResumptionTokenWithValidIdButMissingFile()
    {
        $this->assertNull($this->tokenWorker->getResumptionToken('180000000000000'));
        $this->assertFalse($this->tokenWorker->validateResumptionToken('180000000000000'));
    }

    /**
     * The second value is the name of the file that would be read without validation of the resumption ID.
     */
    public static function invalidResumptionIdProvider(): array
    {
        return [
            'null'                => [null, 'rs_.txt'],
            'empty string'        => ['', 'rs_.txt'],
            'array'               => [['180000000000000'], 'rs_Array.txt'],
            'too short'           => ['1800000000000', 'rs_1800000000000.txt'],
            'letters'             => ['abcdefghijklmno', 'rs_abcdefghijklmno.txt'],
            'letter at the end'   => ['18000000000000a', 'rs_18000000000000a.txt'],
            'negative number'     => ['-18000000000000', 'rs_-18000000000000.txt'],
            'decimal point'       => ['1800000000.00000', 'rs_1800000000.00000.txt'],
            'leading space'       => [' 180000000000000', 'rs_ 180000000000000.txt'],
            'trailing line break' => ["180000000000000\n", "rs_180000000000000\n.txt"],
        ];
    }

    /**
     * A readable token file exists for every ID, so null can only be the result of the validation.
     *
     * @param mixed  $resId
     * @param string $fileName
     */
    #[DataProvider('invalidResumptionIdProvider')]
    public function testGetResumptionTokenWithInvalidId($resId, $fileName)
    {
        $this->createTokenFile($fileName);

        $this->assertNull($this->tokenWorker->getResumptionToken($resId));
        $this->assertFalse($this->tokenWorker->validateResumptionToken($resId));
    }

    /**
     * With an existing directory "rs_" in the resumption path, the user-controlled resumption ID
     * "/../180000000000000" leads to the path "<resumptionPath>/rs_/../180000000000000.txt", which resolves to
     * "<resumptionPath>/180000000000000.txt" and would bypass the file prefix (rs_) if validation was not in place.
     *
     * Additional "../" in the resumption ID would even allow leaving the resumption base path and accessing other
     * .txt files in the workspace.
     */
    public function testGetResumptionTokenPreventsPathTraversal()
    {
        $id = '180000000000000';
        mkdir($this->resumptionPath . DIRECTORY_SEPARATOR . 'rs_');
        $this->createTokenFile($id . '.txt');

        $resId = '/../' . $id;
        $this->assertNull($this->tokenWorker->getResumptionToken($resId));
        $this->assertFalse($this->tokenWorker->validateResumptionToken($resId));
    }

    public function testStoredTokenIsRestoredWithAllProperties()
    {
        $token = new Oai_Model_Resumptiontoken();
        $token->setStartPosition(11);
        $token->setTotalIds(25);
        $token->setDocumentIds([146, 147, 148]);
        $token->setMetadataPrefix('oai_dc');
        $token->setSet('doc-type:article');

        $this->tokenWorker->storeResumptionToken($token);

        $loadedToken = $this->tokenWorker->getResumptionToken($token->getResumptionId());

        $this->assertInstanceOf(Oai_Model_Resumptiontoken::class, $loadedToken);
        $this->assertSame(11, $loadedToken->getStartPosition());
        $this->assertSame(25, $loadedToken->getTotalIds());
        $this->assertSame([146, 147, 148], $loadedToken->getDocumentIds());
        $this->assertSame('oai_dc', $loadedToken->getMetadataPrefix());
        $this->assertSame('doc-type:article', $loadedToken->getSet());
    }

    public function testGetResumptionTokenDoesNotInstantiateOtherClasses()
    {
        $token = new Oai_Model_Resumptiontoken();
        $token->setDocumentIds([new ArrayObject()]);

        $this->tokenWorker->storeResumptionToken($token);

        $loadedToken = $this->tokenWorker->getResumptionToken($token->getResumptionId());

        $this->assertInstanceOf(Oai_Model_Resumptiontoken::class, $loadedToken);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $loadedToken->getDocumentIds()[0]);
    }

    public function testGetResumptionTokenReturnsNullForObjectOfOtherClass()
    {
        $resId = '180000000000000';
        $this->createTestFile('rs_' . $resId . '.txt', serialize(new ArrayObject()), $this->resumptionPath);

        $this->assertNull($this->tokenWorker->getResumptionToken($resId));
    }

    /**
     * @param string $fileName
     */
    private function createTokenFile($fileName)
    {
        $this->createTestFile($fileName, serialize(new Oai_Model_Resumptiontoken()), $this->resumptionPath);
    }
}
