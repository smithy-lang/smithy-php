<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Config;

/**
 * Where the effective value of a client configuration setting came from.
 *
 * {@see self::Plugin} is reserved. Plugin changes made through `with*()`
 * methods record {@see self::Code}.
 */
enum ConfigSources: string
{
    case Code = 'code';
    case Environment = 'environment';
    case ConfigFile = 'config_file';
    case CredentialProvider = 'credential_provider';
    case Plugin = 'plugin';
    case Default = 'default';
}
