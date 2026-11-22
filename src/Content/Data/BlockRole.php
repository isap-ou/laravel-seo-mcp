<?php

namespace Isapp\SeoMcp\Content\Data;

use InvalidArgumentException;

enum BlockRole: string
{
    case Hero = 'hero';
    case Intro = 'intro';
    case Body = 'body';
    case Features = 'features';
    case Steps = 'steps';
    case Faq = 'faq';
    case Cta = 'cta';
    case Form = 'form';
    case Testimonials = 'testimonials';
    case Pricing = 'pricing';
    case Gallery = 'gallery';
    case Related = 'related';
    case Navigation = 'navigation';
    case Other = 'other';

    /**
     * Get the role of a block type from the "seo-mcp.roles" config.
     * The config value is a BlockRole case or its string value.
     * An unmapped type gets the "other" role.
     *
     * @throws InvalidArgumentException When the config gives a role that does not exist.
     */
    public static function forType(string $type): self
    {
        $role = config('seo-mcp.roles')[$type] ?? null;

        if ($role === null) {
            return self::Other;
        }

        if ($role instanceof self) {
            return $role;
        }

        return self::tryFrom($role)
            ?? throw new InvalidArgumentException("Unknown role \"{$role}\" for block type \"{$type}\" (seo-mcp.roles)");
    }
}
