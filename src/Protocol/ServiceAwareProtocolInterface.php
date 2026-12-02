<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol;

use Smithy\Core\Shape\ServiceInterface;

/**
 * Let a protocol adapt itself to the service that uses it.
 *
 * The client protocol resolver calls {@see forService()} on every protocol it
 * selects, so a protocol can read service traits without extra client wiring.
 */
interface ServiceAwareProtocolInterface extends ProtocolInterface
{
    /**
     * Return the protocol to use for `$service`.
     *
     * Return `$this` when the service needs no change.
     */
    public function forService(ServiceInterface $service): ProtocolInterface;
}
