<?php 

namespace NewGeode\EveryLogs\Support\IPinfo;

/**
 * Holds formatted data for a single IP address.
 */
class Details
{
    public ?string $ip = null;
    public ?string $asn = null;
    public ?string $as_name = null;
    public ?string $as_domain = null;
    public ?string $city = null;
    public ?string $region = null;
    public ?string $region_code = null;
    public ?string $country_code = null;
    public ?string $country = null;
    public ?string $continent_code = null;
    public ?string $continent = null;
    public ?string $latitude = null;
    public ?string $longitude = null;
    public ?string $timezone = null;
    public ?string $postal_code = null;
    public ?object $geo = null;
    public ?object $place = null;
    public ?object $as = null;
    public ?array $mobile = null;
    public ?object $anonymous = null;
    public ?bool $is_place = null;
    public ?bool $is_anonymous = null;
    public ?bool $is_anycast = null;
    public ?bool $is_hosting = null;
    public ?bool $is_mobile = null;
    public ?bool $is_satellite = null;
    public ?object $company = null;
    public ?object $abuse = null;
    public ?object $domains = null;


    public function __construct(object $raw_details)
    {
        foreach($raw_details as $property => $value){

            if(!property_exists($this, $property)){
                continue;
            }

            if($value !== null){
                $this->$property = $value;
            }
        }

        if($this->geo != null){
            $this->city = isset($this->geo->city) ? (string) $this->geo->city : null;
            $this->region = isset($this->geo->region) ? (string) $this->geo->region : null;
            $this->region_code = isset($this->geo->region_code) ? (string) $this->geo->region_code : null;
            $this->country_code = isset($this->geo->country_code) ? (string) $this->geo->country_code : null;
            $this->country = isset($this->geo->country) ? (string) $this->geo->country : null;
            $this->continent_code = isset($this->geo->continent_code) ? (string) $this->geo->continent_code : null;
            $this->continent = isset($this->geo->continent) ? (string) $this->geo->continent : null;
            $this->latitude = isset($this->geo->latitude) ? (string) $this->geo->latitude : null;
            $this->longitude = isset($this->geo->longitude) ? (string) $this->geo->longitude : null;
            $this->timezone = isset($this->geo->timezone) ? (string) $this->geo->timezone : null;
            $this->postal_code = isset($this->geo->postal_code) ? (string) $this->geo->postal_code : null;
        }

        if($this->as != null){
            $this->asn = isset($this->as->asn) ? (string) $this->as->asn : null;
            $this->as_name = isset($this->as->name) ? (string) $this->as->name : null;
            $this->as_domain = isset($this->as->domain) ? (string) $this->as->domain : null;
        }
    }
}