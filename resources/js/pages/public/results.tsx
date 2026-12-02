import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Head, useForm } from '@inertiajs/react';
import html2canvas from 'html2canvas';
import { Award, Check, Download, ExternalLink, Facebook, Link2, Linkedin, Lock, Mail, MessageCircle, Share2, Twitter } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface Quiz {
    id: number;
    title: string;
    slug: string;
    brand_settings: {
        primary_color?: string;
        secondary_color?: string;
    } | null;
    cta_settings: {
        label?: string;
        url?: string;
    } | null;
}

interface Submission {
    id: number;
    total_score: number;
    max_score: number | null;
    dimension_scores: Record<string, number> | null;
    report_locked: boolean;
    share_url: string;
    card_url: string;
    card_store_url: string;
    unlock_url: string;
}

interface Outcome {
    name: string;
    description: string;
    content_blocks: Array<{
        type: string;
        content: string;
    }> | null;
    cta_override: {
        label?: string;
        url?: string;
    } | null;
}

interface ResultsPageProps {
    quiz: Quiz;
    submission: Submission;
    outcome: Outcome | null;
}

export default function PublicResults({ quiz, submission, outcome }: ResultsPageProps) {
    const [copied, setCopied] = useState(false);
    const [isGeneratingImage, setIsGeneratingImage] = useState(false);
    const [canNativeShare, setCanNativeShare] = useState(false);
    const shareCardRef = useRef<HTMLDivElement>(null);
    const cardUploadedRef = useRef(false);

    const unlockForm = useForm({ email: '', website: '' });

    useEffect(() => {
        setCanNativeShare(typeof navigator !== 'undefined' && typeof navigator.share === 'function');
    }, []);

    const primaryColor = quiz.brand_settings?.primary_color || '#E97451';
    const ctaLabel = outcome?.cta_override?.label || quiz.cta_settings?.label || 'Learn More';
    const ctaUrl = outcome?.cta_override?.url || quiz.cta_settings?.url;
    const scoreText = submission.max_score
        ? `${submission.total_score}/${submission.max_score}`
        : `${submission.total_score}`;

    const renderCardBlob = async (): Promise<Blob | null> => {
        if (!shareCardRef.current) return null;

        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        const canvas = await html2canvas(shareCardRef.current, {
            backgroundColor: '#ffffff',
            scale: 1,
            useCORS: true,
            logging: false,
        } as any);

        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), 'image/png', 1.0);
        });
    };

    // Render the share card once and upload it, so the share link unfurls
    // with the card image on X/LinkedIn. Silent on failure: sharing still
    // works without the image, it just unfurls as text.
    useEffect(() => {
        if (cardUploadedRef.current) return;
        cardUploadedRef.current = true;

        (async () => {
            try {
                const blob = await renderCardBlob();
                if (!blob) return;

                const xsrf = document.cookie
                    .split('; ')
                    .find((row) => row.startsWith('XSRF-TOKEN='))
                    ?.split('=')[1];

                const formData = new FormData();
                formData.append('card', blob, 'quiz-result-card.png');

                await fetch(submission.card_store_url, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {},
                });
            } catch {
                // Card upload is best-effort.
            }
        })();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const generateShareImage = async (): Promise<Blob | null> => {
        setIsGeneratingImage(true);
        try {
            return await renderCardBlob();
        } catch (error) {
            console.error('Failed to generate image:', error);
            return null;
        } finally {
            setIsGeneratingImage(false);
        }
    };

    const handleCopyLink = async () => {
        await navigator.clipboard.writeText(submission.share_url);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    const handleDownloadImage = async () => {
        const blob = await generateShareImage();
        if (!blob) return;

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${quiz.title.replace(/[^a-z0-9]/gi, '-').toLowerCase()}-results.png`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    };

    // Share text leads with the score and what the reader gets.
    // Every share hands out the share landing URL, which sends the
    // reader to the quiz itself, not to this results page.
    const getShareText = (platform: 'twitter' | 'facebook' | 'linkedin' | 'whatsapp' | 'email') => {
        const verdict = outcome ? ` Verdict: ${outcome.name}.` : '';
        const baseText = `I scored ${scoreText} on "${quiz.title}".${verdict} Two minutes and you get your own call. See where you land:`;

        switch (platform) {
            case 'twitter':
                return baseText;
            case 'facebook':
                return `${baseText}\n\n${submission.share_url}`;
            case 'linkedin':
                return `I scored ${scoreText} on "${quiz.title}".${verdict}\n\nWorth two minutes if a repetitive task is eating your week. It ends with a clear next step, not a sales pitch.\n\n${submission.share_url}`;
            case 'whatsapp':
                return baseText;
            case 'email':
                return `Hey,\n\n${baseText}\n\n${submission.share_url}\n\nLet me know where you land.`;
            default:
                return baseText;
        }
    };

    const getEmailSubject = () => {
        return `I scored ${scoreText} on "${quiz.title}"`;
    };

    const handleShareTwitter = () => {
        const text = getShareText('twitter');
        const url = `https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(submission.share_url)}`;
        window.open(url, '_blank', 'width=550,height=420');
    };

    const handleShareFacebook = () => {
        // Facebook uses quote parameter for pre-filled text
        const text = getShareText('facebook');
        const url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(submission.share_url)}&quote=${encodeURIComponent(text)}`;
        window.open(url, '_blank', 'width=550,height=420');
    };

    const handleShareLinkedIn = () => {
        const url = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(submission.share_url)}`;
        window.open(url, '_blank', 'width=550,height=420');
    };

    const handleShareWhatsApp = () => {
        const text = `${getShareText('whatsapp')} ${submission.share_url}`;
        const url = `https://wa.me/?text=${encodeURIComponent(text)}`;
        window.open(url, '_blank');
    };

    const handleShareEmail = () => {
        const subject = getEmailSubject();
        const body = getShareText('email');
        window.location.href = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
    };

    const handleNativeShare = async () => {
        if (!navigator.share) {
            handleCopyLink();
            return;
        }

        const shareData: ShareData = {
            title: `${quiz.title} - My Results`,
            text: `I scored ${scoreText} on "${quiz.title}".${outcome ? ` Verdict: ${outcome.name}.` : ''} See where you land:`,
            url: submission.share_url,
        };

        // Try to share with image if Web Share API Level 2 is supported
        if (navigator.canShare) {
            const blob = await generateShareImage();
            if (blob) {
                const file = new File([blob], 'quiz-results.png', { type: 'image/png' });
                const shareWithImage = { ...shareData, files: [file] };
                if (navigator.canShare(shareWithImage)) {
                    try {
                        await navigator.share(shareWithImage);
                        return;
                    } catch {
                        // Fall through to share without image
                    }
                }
            }
        }

        try {
            await navigator.share(shareData);
        } catch {
            // User cancelled or share failed
        }
    };

    return (
        <>
            <Head title={`Results - ${quiz.title}`} />
            <div className="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100">
                <div className="mx-auto max-w-2xl px-4 py-12">
                    {/* Results Card */}
                    <Card className="border-0 shadow-xl">
                        <CardHeader className="text-center">
                            <div
                                className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full"
                                style={{ backgroundColor: `${primaryColor}20` }}
                            >
                                <Award className="h-8 w-8" style={{ color: primaryColor }} />
                            </div>
                            <CardTitle className="text-3xl">
                                {outcome ? outcome.name : 'Quiz Complete!'}
                            </CardTitle>
                            <CardDescription className="mt-2 text-base">
                                {outcome 
                                    ? outcome.description 
                                    : 'Thank you for completing the quiz. Here are your results.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            {/* Score Display */}
                            <div className="rounded-lg bg-slate-50 p-6 text-center">
                                <div className="text-sm font-medium uppercase tracking-wider text-muted-foreground">
                                    Your Score
                                </div>
                                <div
                                    className="mt-2 text-5xl font-bold"
                                    style={{ color: primaryColor }}
                                >
                                    {scoreText}
                                </div>
                            </div>

                            {/* Full report email gate */}
                            {submission.report_locked && (
                                <div className="space-y-4 rounded-lg border border-dashed p-6 text-center">
                                    <Lock className="mx-auto h-6 w-6" style={{ color: primaryColor }} />
                                    <h3 className="font-semibold">Your full breakdown is ready</h3>
                                    <p className="text-sm text-muted-foreground">
                                        Drop your email and get the score breakdown plus what to do next, spelled out. No spam, just your report.
                                    </p>
                                    <form
                                        className="mx-auto flex max-w-sm flex-col gap-2 sm:flex-row"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            unlockForm.post(submission.unlock_url, { preserveScroll: true });
                                        }}
                                    >
                                        {/* Honeypot, same as quiz submit */}
                                        <input
                                            type="text"
                                            name="website"
                                            value={unlockForm.data.website}
                                            onChange={(e) => unlockForm.setData('website', e.target.value)}
                                            className="hidden"
                                            tabIndex={-1}
                                            autoComplete="off"
                                        />
                                        <Input
                                            type="email"
                                            required
                                            placeholder="you@company.com"
                                            value={unlockForm.data.email}
                                            onChange={(e) => unlockForm.setData('email', e.target.value)}
                                        />
                                        <Button
                                            type="submit"
                                            disabled={unlockForm.processing}
                                            style={{ backgroundColor: primaryColor }}
                                        >
                                            {unlockForm.processing ? 'Unlocking...' : 'Unlock my report'}
                                        </Button>
                                    </form>
                                    {unlockForm.errors.email && (
                                        <p className="text-sm text-red-600">{unlockForm.errors.email}</p>
                                    )}
                                </div>
                            )}

                            {/* Dimension Scores */}
                            {submission.dimension_scores && Object.keys(submission.dimension_scores).length > 0 && (
                                <div className="space-y-3">
                                    <h3 className="font-semibold">Score Breakdown</h3>
                                    <div className="space-y-2">
                                        {Object.entries(submission.dimension_scores).map(([dimension, score]) => (
                                            <div key={dimension} className="flex items-center justify-between">
                                                <span className="text-muted-foreground">{dimension}</span>
                                                <span className="font-semibold">{score}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Content Blocks */}
                            {outcome?.content_blocks && outcome.content_blocks.length > 0 && (
                                <div className="space-y-4 border-t pt-6">
                                    <h3 className="font-semibold">What's Next</h3>
                                    {outcome.content_blocks.map((block, index) => (
                                        <div key={index} className="prose prose-slate max-w-none">
                                            {block.type === 'text' && <p>{block.content}</p>}
                                            {block.type === 'link' && (
                                                <a
                                                    href={block.content}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center text-primary hover:underline"
                                                    style={{ color: primaryColor }}
                                                >
                                                    {block.content}
                                                    <ExternalLink className="ml-1 h-4 w-4" />
                                                </a>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}

                            {/* Share Your Results Section */}
                            <div className="space-y-4 border-t pt-6">
                                <h3 className="text-center font-semibold">Share Your Results</h3>
                                
                                {/* Social Share Buttons */}
                                <div className="flex flex-wrap justify-center gap-3">
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        onClick={handleShareTwitter}
                                        className="flex items-center gap-2 hover:bg-[#1DA1F2]/10 hover:border-[#1DA1F2] hover:text-[#1DA1F2]"
                                    >
                                        <Twitter className="h-5 w-5" />
                                        <span className="hidden sm:inline">X / Twitter</span>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        onClick={handleShareFacebook}
                                        className="flex items-center gap-2 hover:bg-[#1877F2]/10 hover:border-[#1877F2] hover:text-[#1877F2]"
                                    >
                                        <Facebook className="h-5 w-5" />
                                        <span className="hidden sm:inline">Facebook</span>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        onClick={handleShareLinkedIn}
                                        className="flex items-center gap-2 hover:bg-[#0A66C2]/10 hover:border-[#0A66C2] hover:text-[#0A66C2]"
                                    >
                                        <Linkedin className="h-5 w-5" />
                                        <span className="hidden sm:inline">LinkedIn</span>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        onClick={handleShareWhatsApp}
                                        className="flex items-center gap-2 hover:bg-[#25D366]/10 hover:border-[#25D366] hover:text-[#25D366]"
                                    >
                                        <MessageCircle className="h-5 w-5" />
                                        <span className="hidden sm:inline">WhatsApp</span>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        onClick={handleShareEmail}
                                        className="flex items-center gap-2 hover:bg-slate-100"
                                    >
                                        <Mail className="h-5 w-5" />
                                        <span className="hidden sm:inline">Email</span>
                                    </Button>
                                </div>

                                {/* Download & Copy Actions */}
                                <div className="flex flex-col gap-2 sm:flex-row sm:justify-center">
                                    <Button
                                        variant="secondary"
                                        onClick={handleDownloadImage}
                                        disabled={isGeneratingImage}
                                        className="flex items-center gap-2"
                                    >
                                        <Download className="h-4 w-4" />
                                        {isGeneratingImage ? 'Generating...' : 'Download Image'}
                                    </Button>
                                    <Button
                                        variant="secondary"
                                        onClick={handleCopyLink}
                                        className="flex items-center gap-2"
                                    >
                                        {copied ? (
                                            <>
                                                <Check className="h-4 w-4" />
                                                Link Copied!
                                            </>
                                        ) : (
                                            <>
                                                <Link2 className="h-4 w-4" />
                                                Copy Link
                                            </>
                                        )}
                                    </Button>
                                    {canNativeShare && (
                                        <Button
                                            variant="secondary"
                                            onClick={handleNativeShare}
                                            className="flex items-center gap-2"
                                        >
                                            <Share2 className="h-4 w-4" />
                                            More Options
                                        </Button>
                                    )}
                                </div>
                            </div>

                            {/* CTA Action */}
                            {ctaUrl && (
                                <div className="border-t pt-6">
                                    <Button
                                        asChild
                                        size="lg"
                                        className="w-full hover:opacity-90"
                                        style={{ backgroundColor: primaryColor }}
                                    >
                                        <a href={ctaUrl} target="_blank" rel="noopener noreferrer">
                                            {ctaLabel}
                                            <ExternalLink className="ml-2 h-4 w-4" />
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Footer */}
                    <div className="mt-8 text-center text-sm text-muted-foreground">
                        <p>Powered by D'Quizz</p>
                    </div>
                </div>
            </div>

            {/* Share card: rendered off-screen at 1200x630 with real DOM text,
                captured by html2canvas and uploaded for OG unfurls.
                Inline styles only so the capture stays faithful. */}
            <div
                ref={shareCardRef}
                style={{
                    position: 'absolute',
                    left: '-9999px',
                    top: 0,
                    width: '1200px',
                    height: '630px',
                    backgroundColor: '#ffffff',
                    fontFamily: "'Instrument Sans', system-ui, sans-serif",
                    color: '#0f172a',
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: 'center',
                    justifyContent: 'center',
                    padding: '60px',
                    boxSizing: 'border-box',
                    textAlign: 'center',
                }}
            >
                <div style={{ fontSize: '28px', fontWeight: 600, color: primaryColor, letterSpacing: '2px' }}>
                    D'QUIZZ
                </div>
                <div style={{ fontSize: '40px', fontWeight: 700, marginTop: '28px', maxWidth: '980px' }}>
                    {quiz.title}
                </div>
                <div style={{ fontSize: '24px', color: '#64748b', marginTop: '36px' }}>I scored</div>
                <div style={{ fontSize: '150px', fontWeight: 800, lineHeight: 1.05, color: primaryColor }}>
                    {scoreText}
                </div>
                {outcome && (
                    <div style={{ fontSize: '36px', fontWeight: 700, marginTop: '24px' }}>{outcome.name}</div>
                )}
                <div style={{ fontSize: '24px', color: '#64748b', marginTop: '28px' }}>
                    Two minutes and you get your own call.
                </div>
            </div>
        </>
    );
}
