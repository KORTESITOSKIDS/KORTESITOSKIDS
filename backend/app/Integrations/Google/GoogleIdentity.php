<?php

namespace App\Integrations\Google;

readonly class GoogleIdentity
{
    public function __construct(
        public string $id,
        public string $email,
        public string $name,
        public ?string $hostedDomain,
        public ?string $avatar = null,
    ) {}

    // Google only vouches for Gmail and Workspace addresses, so only those can join an existing account.
    public function ownsEmail(): bool
    {
        return $this->hostedDomain !== null || str_ends_with($this->email, '@gmail.com');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'hosted_domain' => $this->hostedDomain,
            'avatar' => $this->avatar,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['email'],
            $data['name'],
            $data['hosted_domain'],
            $data['avatar'] ?? null,
        );
    }
}
